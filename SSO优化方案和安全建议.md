# SSO优化方案和安全建议

## 一、当前问题分析

### 1. 性能问题

#### 问题1：每次验证都读取文件/数据库
- **现状**：每次调用`verifyLogin()`都会读取Session文件或查询数据库
- **影响**：高并发场景下会产生大量I/O操作，影响性能
- **优化方案**：添加内存缓存（已实现）

#### 问题2：大量debug日志
- **现状**：代码中有大量`log_message('debug', ...)`调用
- **影响**：生产环境会产生大量日志文件，影响磁盘I/O和性能
- **优化方案**：仅在开发环境输出debug日志（已实现）

#### 问题3：正则表达式解析Session数据
- **现状**：使用正则表达式解析Session数据，不够可靠
- **影响**：匹配失败率高，需要多次尝试
- **优化方案**：使用专门的解析函数（已实现）

### 2. 安全问题

#### 问题1：Session ID通过URL传递
- **现状**：登录后通过URL参数传递Session ID：`?session_id=xxx`
- **风险**：
  1. Session ID暴露在URL中，可能被记录到服务器日志、浏览器历史、Referer头等
  2. 如果用户分享URL，Session ID会被泄露
  3. 容易被中间人攻击获取
- **结论**：**Session ID通过URL传递不安全**

#### 问题2："只在服务器间传递"的说法不准确
- **现状**：文档中提到"Session ID只在服务器间传递"
- **实际情况**：
  1. Session ID通过URL传递，浏览器会看到
  2. 业务网站需要将Session ID存储到Cookie中
  3. 整个过程涉及浏览器，不是纯粹的服务器间通信
- **结论**：**这个说法不准确，存在误导**

### 3. 架构问题

#### 问题1：Session ID验证方式不够高效
- **现状**：需要读取Session文件/数据库，然后解析数据
- **影响**：每次验证都需要I/O操作
- **优化方案**：推荐使用JWT Token

## 二、优化方案

### 方案1：使用JWT Token（推荐）

#### 优势
1. **安全性高**：Token包含签名，无法伪造
2. **无状态**：不需要读取Session存储
3. **跨域友好**：可以在不同域名间安全传递
4. **性能好**：验证速度快，无需I/O操作

#### 实现方式

**1. 修改登录流程，生成JWT Token**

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
        
        // 生成JWT Token（用于SSO）
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            $jwt = auth('jwt');
            $token = $jwt->generateToken($user);
            
            // 将Token附加到重定向URL（使用POST或通过Cookie传递更安全）
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'token=' . urlencode($token);
            
            // 或者通过Cookie传递（更安全）
            // $this->response->setCookie('sso_token', $token, [
            //     'expires' => $remember ? time() + 86400 * 30 : time() + 3600,
            //     'httponly' => true,
            //     'secure' => true, // HTTPS only
            //     'samesite' => 'None', // 跨域Cookie
            // ]);
            
            return redirect()->to($redirectUrl);
        }
    }

    return $result;
}
```

**2. 业务网站使用JWT Token验证**

```php
// 业务网站验证登录
$token = $this->request->getGet('token') ?? $this->request->getCookie('sso_token');
if ($token) {
    $userInfo = $this->userCenter->verifyLogin($token); // 传递JWT Token
    if ($userInfo) {
        // 登录成功，创建本地Session
        session()->set('user', $userInfo);
    }
}
```

#### 安全性提升
1. **Token签名验证**：确保Token未被篡改
2. **过期时间控制**：Token有过期时间，自动失效
3. **可选的HTTPS传输**：通过HTTPS传输Token更安全
4. **Cookie传递**：使用HttpOnly Cookie传递Token，防止XSS攻击

### 方案2：使用共享Session存储（Redis）

#### 优势
1. **性能好**：Redis读取速度快
2. **跨域支持**：多个应用可以共享同一个Redis
3. **实时性**：Session数据实时同步

#### 实现方式

**1. 配置Redis Session存储**

```php
// usercenter/app/Config/Session.php
public string $driver = \CodeIgniter\Session\Handlers\RedisHandler::class;
public string $savePath = 'tcp://127.0.0.1:6379?auth=password&database=0';
```

**2. 业务网站直接读取Redis**

```php
// 业务网站验证登录
$redis = new \Redis();
$redis->connect('127.0.0.1', 6379);
$redis->auth('password');
$redis->select(0);

$sessionId = $this->request->getCookie('ci_session');
$sessionData = $redis->get('ci_session:' . $sessionId);
if ($sessionData) {
    // 解析Session数据，获取用户信息
    $userInfo = $this->parseSessionData($sessionData);
}
```

### 方案3：使用专门的SSO Token

#### 优势
1. **安全性高**：Token可以包含更多安全信息（IP、User-Agent等）
2. **可控性强**：可以控制Token的生成、验证、撤销
3. **灵活性好**：可以为不同应用生成不同的Token

#### 实现方式

**1. 创建SSO Token表**

```sql
CREATE TABLE sso_tokens (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    app_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL,
    INDEX idx_token (token),
    INDEX idx_user_app (user_id, app_id)
);
```

**2. 生成SSO Token**

```php
// 登录成功后生成SSO Token
$token = bin2hex(random_bytes(32));
$expiresAt = $remember ? date('Y-m-d H:i:s', time() + 86400 * 30) : date('Y-m-d H:i:s', time() + 3600);

$ssoTokenModel = new SsoTokenModel();
$ssoTokenModel->insert([
    'user_id' => $user->id,
    'app_id' => $appId,
    'token' => hash('sha256', $token),
    'expires_at' => $expiresAt,
    'created_at' => date('Y-m-d H:i:s'),
]);

// 返回Token给业务网站
return $token;
```

**3. 验证SSO Token**

```php
// 验证Token
$hashedToken = hash('sha256', $token);
$ssoToken = $ssoTokenModel->where('token', $hashedToken)
    ->where('expires_at', '>', date('Y-m-d H:i:s'))
    ->first();

if ($ssoToken) {
    $user = $userModel->find($ssoToken->user_id);
    return $user;
}
```

## 三、代码优化

### 1. 性能优化

#### 已实现的优化
1. **内存缓存**：Session数据解析结果缓存5分钟
2. **条件日志**：仅在开发环境输出debug日志
3. **解析函数**：使用专门的解析函数替代正则表达式

#### 建议的进一步优化
1. **Redis缓存**：使用Redis缓存用户信息
2. **连接池**：数据库连接池
3. **异步处理**：活动日志异步写入

### 2. 安全性优化

#### 已实现的优化
1. **JWT支持**：优先使用JWT Token验证
2. **应用授权**：验证app_id和app_secret

#### 建议的进一步优化
1. **HTTPS强制**：生产环境强制使用HTTPS
2. **Token刷新**：实现Token刷新机制
3. **IP验证**：可选地验证请求IP
4. **Rate Limiting**：限制API调用频率

### 3. 代码质量优化

#### 已实现的优化
1. **清理测试代码**：移除硬编码的测试数据
2. **错误处理**：改进错误处理逻辑
3. **代码注释**：添加详细的代码注释

## 四、推荐方案

### 短期方案（立即可用）
1. **使用JWT Token**：修改登录流程，生成JWT Token
2. **优化Session ID验证**：使用解析函数替代正则表达式
3. **添加缓存**：Session数据解析结果缓存

### 长期方案（逐步迁移）
1. **完全迁移到JWT**：所有业务网站使用JWT Token
2. **Redis Session**：使用Redis作为Session存储
3. **专门的SSO服务**：独立的SSO服务，支持更多功能

## 五、安全建议

### 1. Session ID传递
- ❌ **不推荐**：通过URL传递Session ID
- ✅ **推荐**：通过Cookie传递（HttpOnly, Secure, SameSite）

### 2. Token传递
- ❌ **不推荐**：通过URL传递Token
- ✅ **推荐**：通过Cookie或HTTP Header传递

### 3. HTTPS
- ✅ **必须**：生产环境必须使用HTTPS
- ✅ **Cookie安全**：设置Secure标志，仅HTTPS传输

### 4. Token管理
- ✅ **过期时间**：设置合理的Token过期时间
- ✅ **刷新机制**：实现Token刷新机制
- ✅ **撤销机制**：支持Token撤销（退出登录时）

## 六、总结

### 当前方案的问题
1. **安全性**：Session ID通过URL传递不安全
2. **性能**：每次验证都需要I/O操作
3. **可靠性**：正则表达式解析不够可靠

### 优化后的方案
1. **安全性**：使用JWT Token，通过Cookie传递
2. **性能**：添加缓存，减少I/O操作
3. **可靠性**：使用专门的解析函数

### 建议
1. **立即实施**：优化Session ID验证（已实现）
2. **短期迁移**：逐步迁移到JWT Token
3. **长期规划**：考虑使用Redis或专门的SSO服务

