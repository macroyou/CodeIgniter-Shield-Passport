# SSO完整解决方案

## 问题根源

业务网站和用户中心是不同的服务器，Session Cookie无法跨域共享。当业务网站调用 `verifyLogin()` 时，用户中心的Session无法被访问到。

## 解决方案

### 方案1：使用Session ID传递（推荐用于同服务器或共享Session存储）

#### 1. 修改用户中心登录流程

在用户中心登录成功后，将Session ID返回给业务网站：

**修改 `usercenter/app/Controllers/Auth/LoginController.php`：**

```php
public function loginAction(): RedirectResponse
{
    $remember = (bool) $this->request->getPost('remember');
    $redirectUrl = $this->request->getPost('redirect_url');

    // 调用父类方法进行登录
    $result = parent::loginAction();

    // 如果登录成功，记录登录日志和活动
    if (auth()->loggedIn()) {
        $user = auth()->user();
        $loginLogModel = new UserLoginLogModel();
        $activityModel = new UserActivityModel();

        // 记录登录日志
        $loginLogModel->insert([
            'user_id'    => $user->id,
            'app_id'     => null,
            'login_ip'   => $this->request->getIPAddress(),
            'login_time' => date('Y-m-d H:i:s'),
            'remember_me' => $remember ? 1 : 0,
        ]);

        // 更新用户最后活动时间
        $userModel = auth()->getProvider();
        $userModel->update($user->id, [
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);

        // 如果有重定向URL（来自业务网站），将Session ID附加到URL
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            $sessionId = session_id();
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'session_id=' . urlencode($sessionId);
            return redirect()->to($redirectUrl);
        }
    }

    return $result;
}
```

#### 2. 业务网站接收Session ID

在业务网站的登录回调页面：

```php
public function loginCallback()
{
    // 从URL参数获取Session ID
    $sessionId = $this->request->getGet('session_id');
    
    if ($sessionId) {
        // 将Session ID存储到业务网站的Session中
        session()->set('user_center_session_id', $sessionId);
        
        // 也可以存储用户信息（如果API返回了）
        // $userInfo = $this->userCenter->verifyLogin($sessionId);
        // if ($userInfo) {
        //     session()->set('user_info', $userInfo);
        // }
    }
    
    // 重定向到首页
    return redirect()->to('/');
}
```

#### 3. 业务网站验证登录状态

```php
public function index()
{
    // 获取用户中心的Session ID
    $sessionId = session()->get('user_center_session_id');
    
    // 验证登录状态
    $userInfo = $this->userCenter->verifyLogin($sessionId);
    
    if (!$userInfo) {
        // 未登录，跳转到用户中心
        $redirectUrl = current_url();
        $loginUrl = getenv('USER_CENTER_API_URL') . '/login?redirect_url=' . urlencode($redirectUrl);
        return redirect()->to($loginUrl);
    }
    
    // 已登录，显示页面
    $data = [
        'user' => $userInfo,
    ];
    
    return view('home', $data);
}
```

### 方案2：使用JWT Token（推荐用于跨域）

#### 1. 修改用户中心登录流程，生成JWT Token

**修改 `usercenter/app/Controllers/Auth/LoginController.php`：**

```php
public function loginAction(): RedirectResponse
{
    $remember = (bool) $this->request->getPost('remember');
    $redirectUrl = $this->request->getPost('redirect_url');

    // 调用父类方法进行登录
    $result = parent::loginAction();

    // 如果登录成功
    if (auth()->loggedIn()) {
        $user = auth()->user();
        
        // ... 记录登录日志等代码 ...
        
        // 生成JWT Token
        $jwtManager = service('jwtmanager');
        $token = $jwtManager->generateToken($user);
        
        // 如果有重定向URL（来自业务网站），将Token附加到URL
        if ($redirectUrl && filter_var($redirectUrl, FILTER_VALIDATE_URL)) {
            $separator = strpos($redirectUrl, '?') !== false ? '&' : '?';
            $redirectUrl .= $separator . 'token=' . urlencode($token);
            return redirect()->to($redirectUrl);
        }
    }

    return $result;
}
```

#### 2. 业务网站接收JWT Token

```php
public function loginCallback()
{
    // 从URL参数获取JWT Token
    $token = $this->request->getGet('token');
    
    if ($token) {
        // 将Token存储到业务网站的Session中
        session()->set('user_token', $token);
    }
    
    // 重定向到首页
    return redirect()->to('/');
}
```

#### 3. 业务网站验证登录状态

```php
public function index()
{
    // 获取JWT Token
    $token = session()->get('user_token');
    
    // 验证登录状态（需要添加Bearer前缀）
    $userInfo = $this->userCenter->verifyLogin('Bearer ' . $token);
    
    if (!$userInfo) {
        // 未登录，跳转到用户中心
        $redirectUrl = current_url();
        $loginUrl = getenv('USER_CENTER_API_URL') . '/login?redirect_url=' . urlencode($redirectUrl);
        return redirect()->to($loginUrl);
    }
    
    // 已登录，显示页面
    $data = [
        'user' => $userInfo,
    ];
    
    return view('home', $data);
}
```

## 调试步骤

### 步骤1：启用调试模式

在业务网站调用 `verifyLogin()` 时添加 `debug=1` 参数：

```php
// 修改 UserCenterClient::verifyLogin() 方法
public function verifyLogin($token = null)
{
    $url = $this->apiUrl . '/api/sso/verify';
    
    $data = [
        'app_id' => $this->appId,
        'app_secret' => $this->appSecret,
        'debug' => 1, // 启用调试
    ];
    
    if ($token) {
        $data['token'] = $token;
    }

    $response = $this->httpPost($url, $data);
    
    // 打印调试信息
    if (isset($response['debug'])) {
        log_message('debug', 'SSO调试: ' . json_encode($response['debug'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        // 或者直接输出（开发环境）
        if (ENVIRONMENT === 'development') {
            echo '<pre>调试信息：';
            print_r($response['debug']);
            echo '</pre>';
        }
    }
    
    if ($response && isset($response['success']) && $response['success']) {
        return $response['data'];
    }
    
    return null;
}
```

### 步骤2：检查调试输出

调用 `verifyLogin()` 后，查看返回的 `debug` 信息：

- `app_verified`: 应用授权是否通过
- `token_provided`: 是否提供了token
- `token_type`: token类型（Bearer/Session/None）
- `auth_method`: 使用的认证方式
- `final_status`: 最终状态
- `session_name`: Session名称
- `cookies`: 收到的Cookie
- `headers`: 请求头信息

### 步骤3：根据调试信息定位问题

1. **如果 `app_verified` 为 false**：
   - 检查 `app_id` 和 `app_secret` 是否正确
   - 检查应用是否在用户中心注册

2. **如果 `token_provided` 为 false**：
   - 检查业务网站是否正确传递了token
   - 检查Session中是否存储了token

3. **如果 `auth_method` 为空**：
   - Session认证失败：检查Session是否可访问
   - JWT认证失败：检查Token格式和有效性

4. **如果 `final_status` 为"未找到用户"**：
   - 用户在用户中心可能没有登录
   - Session可能已过期
   - Token可能无效

## 快速测试

### 测试1：直接测试API

```bash
# 在用户中心登录后，获取Session ID
# 然后使用curl测试
curl -X POST http://usercenter.example.com/api/sso/verify \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "app_id=your_app_id" \
  -d "app_secret=your_app_secret" \
  -d "debug=1" \
  -d "token=your_session_id_or_jwt_token"
```

### 测试2：在业务网站添加调试页面

```php
// 在业务网站创建一个测试控制器
public function testSSO()
{
    $sessionId = session()->get('user_center_session_id');
    $token = session()->get('user_token');
    
    echo '<h2>调试信息</h2>';
    echo '<p>Session ID: ' . ($sessionId ?: '未设置') . '</p>';
    echo '<p>Token: ' . ($token ? '已设置' : '未设置') . '</p>';
    
    // 测试验证
    $userInfo = $this->userCenter->verifyLogin($sessionId ?: ('Bearer ' . $token));
    
    echo '<pre>';
    print_r($userInfo);
    echo '</pre>';
}
```

## 推荐实现

**推荐使用方案1（Session ID传递）**，因为：
1. 实现简单
2. 不需要额外的JWT配置
3. 安全性好（Session ID只在服务器间传递）

**如果必须跨域，使用方案2（JWT Token）**。

