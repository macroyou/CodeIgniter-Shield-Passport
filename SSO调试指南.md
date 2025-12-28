# SSO调试指南

## 问题分析

当业务网站调用 `verifyLogin()` 返回 `null` 时，可能的原因有：

1. **跨域Session问题**：业务网站和用户中心是不同的服务器，Session Cookie无法跨域共享
2. **Token传递问题**：业务网站没有正确传递token
3. **应用授权问题**：`app_id` 或 `app_secret` 不正确
4. **用户未登录**：用户在用户中心实际上没有登录

## 调试方法

### 1. 启用调试模式

在业务网站调用 `verifyLogin()` 时，添加 `debug` 参数：

```php
// 在 UserCenterClient 类中修改 verifyLogin 方法
public function verifyLogin($token = null)
{
    $url = $this->apiUrl . '/api/sso/verify';
    
    $data = [
        'app_id' => $this->appId,
        'app_secret' => $this->appSecret,
        'debug' => true, // 启用调试模式
    ];
    
    if ($token) {
        $data['token'] = $token;
    }

    $response = $this->httpPost($url, $data);
    
    // 打印调试信息
    if (isset($response['debug'])) {
        log_message('debug', 'SSO调试信息: ' . json_encode($response['debug'], JSON_UNESCAPED_UNICODE));
        echo '<pre>';
        print_r($response['debug']);
        echo '</pre>';
    }
    
    if ($response && isset($response['success']) && $response['success']) {
        return $response['data'];
    }
    
    return null;
}
```

### 2. 检查Session Cookie传递

在业务网站的控制器中添加调试代码：

```php
public function index()
{
    // 检查Session Cookie
    $sessionName = session_name();
    $sessionId = session()->get($sessionName);
    
    log_message('debug', 'Session名称: ' . $sessionName);
    log_message('debug', 'Session ID: ' . $sessionId);
    log_message('debug', '所有Cookie: ' . json_encode($_COOKIE));
    
    // 检查用户中心Cookie（如果设置了共享域名）
    $userCenterCookie = $this->request->getCookie('ci_session'); // CodeIgniter默认Session名称
    log_message('debug', '用户中心Cookie: ' . $userCenterCookie);
    
    // 检查登录状态
    $token = session()->get('user_token');
    log_message('debug', 'Token: ' . ($token ? '已设置' : '未设置'));
    
    $userInfo = $this->userCenter->verifyLogin($token);
    
    // ...
}
```

### 3. 直接测试API

使用curl或Postman直接测试API：

```bash
# 测试验证接口
curl -X POST http://usercenter.example.com/api/sso/verify \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "app_id=your_app_id" \
  -d "app_secret=your_app_secret" \
  -d "debug=1" \
  -d "token=your_token_here"
```

### 4. 检查用户中心Session

在用户中心登录后，检查Session：

```php
// 在用户中心的任意控制器中
public function checkSession()
{
    $data = [
        'logged_in' => auth()->loggedIn(),
        'user_id' => auth()->loggedIn() ? auth()->user()->id : null,
        'session_id' => session_id(),
        'session_name' => session_name(),
        'session_data' => session()->get(),
    ];
    
    return $this->response->setJSON($data);
}
```

## 解决方案

### 方案1：使用共享Cookie域名（推荐，适用于同域名或子域名）

如果业务网站和用户中心在同一域名或子域名下（如 `app1.example.com` 和 `usercenter.example.com`），可以配置共享Cookie：

1. **配置用户中心Cookie域名**：

在 `usercenter/app/Config/Session.php` 中：

```php
public string $cookieDomain = '.example.com'; // 注意前面的点号
```

2. **业务网站读取用户中心Cookie**：

```php
// 在业务网站中
$userCenterSessionId = $this->request->getCookie('ci_session');
if ($userCenterSessionId) {
    // 将Session ID作为token传递
    $userInfo = $this->userCenter->verifyLogin($userCenterSessionId);
}
```

### 方案2：使用JWT Token（推荐，适用于跨域）

1. **用户中心登录后生成JWT Token**：

修改 `LoginController`，登录成功后生成JWT Token并返回给业务网站。

2. **业务网站存储JWT Token**：

```php
// 登录回调后，从URL参数获取token
$token = $this->request->getGet('token');
if ($token) {
    session()->set('user_token', $token);
}
```

3. **验证时传递JWT Token**：

```php
$token = session()->get('user_token');
$userInfo = $this->userCenter->verifyLogin('Bearer ' . $token);
```

### 方案3：使用Session ID传递（临时方案）

如果业务网站和用户中心在同一服务器或可以共享Session存储：

1. **登录后获取Session ID**：

```php
// 在用户中心登录成功后
$sessionId = session_id();
// 将Session ID返回给业务网站（通过URL参数或数据库）
```

2. **业务网站传递Session ID**：

```php
$sessionId = session()->get('user_center_session_id');
$userInfo = $this->userCenter->verifyLogin($sessionId);
```

## 常见问题排查清单

- [ ] 应用是否已在用户中心注册？
- [ ] `app_id` 和 `app_secret` 是否正确？
- [ ] 用户在用户中心是否已登录？
- [ ] Token是否正确传递？
- [ ] Cookie域名是否配置正确？
- [ ] 是否启用了CORS（如果跨域）？
- [ ] Session存储是否可访问（如果使用共享Session）？

## 调试输出示例

启用调试后，API会返回类似以下的信息：

```json
{
    "success": false,
    "message": "登录状态已过期或无效",
    "data": null,
    "debug": {
        "app_verified": true,
        "token_provided": false,
        "token_type": "None",
        "final_status": "未找到用户",
        "session_name": "ci_session",
        "cookies": {
            "ci_session": "abc123..."
        },
        "headers": {
            "Authorization": ""
        }
    }
}
```

根据调试信息，可以准确定位问题所在。

