# CodeIgniter Shield功能使用分析和优化建议

## 一、Shield已提供的功能

根据[CodeIgniter Shield官方文档](https://shield.codeigniter.com/)和[GitHub源码](https://github.com/codeigniter4/shield)，Shield v1.2.0已经提供了以下认证方式：

### 1. Session认证（已使用）
- ✅ 已正确使用
- 用于Web登录
- 存储在Session中

### 2. Access Token认证（未充分利用）
- ⚠️ 已配置但未充分利用
- 存储在`auth_identities`表中，`type`为`'access_token'`
- 适合长期有效的API Token
- 可以撤销（revoke）

### 3. JWT Token认证（已配置，但未充分利用）
- ⚠️ 已配置但未充分利用
- 无状态，不需要存储
- 适合短期有效的Token
- 已配置`AuthJWT.php`

### 4. HMAC Token认证（未使用）
- ❌ 未使用
- 适合需要请求签名的场景

### 5. auth_token_logins表（已创建）
- ✅ 已创建
- 用于记录Bearer Token类型的登录尝试（包括Access Token和JWT）
- 这是Shield官方提供的审计表，不是我们需要的SSO Token表

## 二、当前实现的问题

### 问题1：重复造轮子 - SSO Token表
**我的建议**：创建独立的`sso_tokens`表
**实际情况**：Shield已经提供了Access Token功能，存储在`auth_identities`表中

**结论**：不需要创建新的SSO Token表，应该使用Shield的Access Token功能

### 问题2：JWT Token未充分利用
**当前状态**：
- ✅ 已配置`AuthJWT.php`
- ✅ 已在`SsoApiController`中支持JWT验证
- ❌ 但登录时未生成JWT Token

**应该做的**：登录成功后生成JWT Token，返回给业务网站

### 问题3：Access Token未使用
**当前状态**：
- ✅ Shield已提供`generateAccessToken()`方法
- ❌ 但未在SSO流程中使用

**应该做的**：如果需要长期有效的Token，使用Access Token

## 三、auth_token_logins表的作用

### 表结构
```sql
CREATE TABLE auth_token_logins (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ip_address VARCHAR(255),
    user_agent VARCHAR(255),
    id_type VARCHAR(100),      -- Token类型，如'access_token'或'jwt'
    identifier VARCHAR(191),   -- Token的hash值（成功时）或原始值（失败时）
    user_id INT,              -- 成功登录的用户ID
    date DATETIME,
    success TINYINT(1)       -- 是否成功
);
```

### 用途
1. **审计日志**：记录所有Bearer Token类型的登录尝试
2. **安全监控**：可以分析失败的登录尝试
3. **用户追踪**：可以查看用户的Token使用情况

### 与SSO Token表的区别
- **auth_token_logins**：Shield官方提供的审计表，记录登录尝试
- **sso_tokens**（我建议的）：用于存储和管理SSO Token（但实际上不需要，因为可以使用Access Token）

## 四、正确的实现方式

### 方案1：使用JWT Token（推荐用于SSO）

#### 优势
1. **无状态**：不需要存储，验证速度快
2. **跨域友好**：可以在不同域名间安全传递
3. **Shield原生支持**：直接使用Shield的JWT功能

#### 实现方式

**1. 登录时生成JWT Token**

```php
// usercenter/app/Controllers/Auth/LoginController.php
public function loginAction(): RedirectResponse
{
    $remember = (bool) $this->request->getPost('remember');
    $redirectUrl = $this->request->getPost('redirect_url');

    $result = parent::loginAction();

    if (auth()->loggedIn()) {
        $user = auth()->user();
        
        // 记录登录日志
        $loginLogModel = new UserLoginLogModel();
        $loginLogModel->insert([
            'user_id'    => $user->id,
            'app_id'     => null,
            'login_ip'   => $this->request->getIPAddress(),
            'login_time' => date('Y-m-d H:i:s'),
            'remember_me' => $remember ? 1 : 0,
        ]);

        // 更新用户活动时间
        $userModel = auth()->getProvider();
        $userModel->update($user->id, [
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);
        
        // 生成JWT Token（使用Shield的JWTManager）
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            /** @var \CodeIgniter\Shield\Authentication\JWTManager $jwtManager */
            $jwtManager = service('jwtmanager');
            
            // 设置Token过期时间（记住登录时更长）
            $ttl = $remember ? 86400 * 30 : 3600; // 30天或1小时
            
            // 生成JWT Token
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 将Token附加到重定向URL（或通过Cookie传递）
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'token=' . urlencode($jwtToken);
            
            return redirect()->to($redirectUrl);
        }
    }

    return $result;
}
```

**2. 业务网站验证JWT Token**

```php
// 业务网站验证登录
$token = $this->request->getGet('token') ?? $this->request->getHeaderLine('Authorization');
if ($token) {
    // 移除Bearer前缀（如果有）
    if (strpos($token, 'Bearer ') === 0) {
        $token = substr($token, 7);
    }
    
    // 使用Shield的JWT认证
    $jwt = auth('jwt');
    $result = $jwt->attempt(['token' => $token]);
    
    if ($result->isOK()) {
        $user = $jwt->getUser();
        // 登录成功，创建本地Session
        session()->set('user', [
            'id' => $user->id,
            'username' => $user->username,
        ]);
    }
}
```

### 方案2：使用Access Token（适合长期有效的Token）

#### 优势
1. **可撤销**：可以随时撤销Token
2. **可管理**：可以查看和管理所有Token
3. **长期有效**：适合需要长期保持登录的场景

#### 实现方式

**1. 登录时生成Access Token**

```php
// usercenter/app/Controllers/Auth/LoginController.php
public function loginAction(): RedirectResponse
{
    // ... 登录逻辑 ...
    
    if (auth()->loggedIn()) {
        $user = auth()->user();
        
        // 生成Access Token（使用Shield的generateAccessToken方法）
        $tokenName = 'SSO-' . date('Y-m-d H:i:s');
        $accessToken = $user->generateAccessToken($tokenName);
        
        // 返回Token（仅此一次可见）
        $rawToken = $accessToken->raw_token;
        
        // 将Token附加到重定向URL
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'token=' . urlencode($rawToken);
            return redirect()->to($redirectUrl);
        }
    }
}
```

**2. 业务网站验证Access Token**

```php
// 业务网站验证登录
$token = $this->request->getGet('token') ?? $this->request->getHeaderLine('Authorization');
if ($token) {
    // 移除Bearer前缀（如果有）
    if (strpos($token, 'Bearer ') === 0) {
        $token = substr($token, 7);
    }
    
    // 使用Shield的Access Token认证
    $tokens = auth('tokens');
    $result = $tokens->attempt(['token' => $token]);
    
    if ($result->isOK()) {
        $user = $tokens->getUser();
        // 登录成功
    }
}
```

## 五、优化建议

### 1. 移除重复的SSO Token表建议
- ❌ 不需要创建`sso_tokens`表
- ✅ 使用Shield的Access Token功能（存储在`auth_identities`表中）

### 2. 充分利用Shield的JWT功能
- ✅ 使用`JWTManager::generateToken()`生成Token
- ✅ 使用`auth('jwt')->attempt()`验证Token
- ✅ 不需要自己实现JWT逻辑

### 3. 充分利用Shield的Access Token功能
- ✅ 使用`$user->generateAccessToken()`生成Token
- ✅ 使用`auth('tokens')->attempt()`验证Token
- ✅ 可以撤销Token：`$user->revokeAccessToken($tokenId)`

### 4. 使用auth_token_logins表
- ✅ 这个表已经创建，Shield会自动记录Token登录尝试
- ✅ 可以用于审计和安全监控

## 六、修正后的推荐方案

### 短期方案（立即可用）
1. **使用JWT Token**：登录时生成JWT Token，业务网站验证
2. **使用Shield的JWTManager**：不需要自己实现JWT逻辑
3. **移除Session ID传递**：不再通过URL传递Session ID

### 长期方案（按需选择）
1. **JWT Token**：适合短期有效的Token（1小时-30天）
2. **Access Token**：适合长期有效的Token（可以设置很长的过期时间）
3. **混合使用**：JWT用于短期，Access Token用于长期

## 七、总结

### 我的错误
1. ❌ 建议创建独立的SSO Token表（实际上不需要，Shield已有Access Token）
2. ❌ 未充分利用Shield的JWT功能（应该使用JWTManager）
3. ❌ 未充分利用Shield的Access Token功能

### 正确的做法
1. ✅ 使用Shield的JWT功能（`JWTManager::generateToken()`）
2. ✅ 使用Shield的Access Token功能（`$user->generateAccessToken()`）
3. ✅ 使用Shield的认证方法（`auth('jwt')->attempt()`或`auth('tokens')->attempt()`）
4. ✅ 利用`auth_token_logins`表进行审计

### 参考资源
- [Shield官方文档](https://shield.codeigniter.com/)
- [Shield GitHub](https://github.com/codeigniter4/shield)
- [JWT认证文档](https://shield.codeigniter.com/addons/jwt/)
- [Access Token文档](https://shield.codeigniter.com/guides/api_tokens/)

