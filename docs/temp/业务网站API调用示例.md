# 业务网站API调用示例

本文档提供业务网站如何调用用户中心API的示例代码。

## 前置准备

### 1. 注册应用

在用户中心管理后台注册您的业务网站应用，获取：
- `app_id`: 应用标识
- `app_secret`: 授权码

### 2. 配置信息

```php
// 用户中心API地址
define('USER_CENTER_API_URL', 'http://usercenter.example.com');

// 应用授权信息
define('APP_ID', 'your_app_id');
define('APP_SECRET', 'your_app_secret');
```

## PHP示例代码

### 1. SSO登录验证类

```php
<?php

/**
 * 用户中心SSO客户端类
 */
class UserCenterClient
{
    private $apiUrl;
    private $appId;
    private $appSecret;

    public function __construct($apiUrl, $appId, $appSecret)
    {
        $this->apiUrl = rtrim($apiUrl, '/');
        $this->appId = $appId;
        $this->appSecret = $appSecret;
    }

    /**
     * 验证用户登录状态
     * 
     * @param string $token 用户登录凭证（Session Token或JWT Token）
     * @return array|null 返回用户信息或null
     */
    public function verifyLogin($token = null)
    {
        $url = $this->apiUrl . '/api/sso/verify';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }

        $response = $this->httpPost($url, $data);
        
        if ($response && isset($response['success']) && $response['success']) {
            return $response['data'];
        }
        
        return null;
    }

    /**
     * 发送活动心跳
     * 
     * @param int $userId 用户ID
     * @param string $token 用户登录凭证
     * @return bool 是否成功
     */
    public function sendHeartbeat($userId, $token = null)
    {
        $url = $this->apiUrl . '/api/sso/heartbeat';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
            'user_id' => $userId,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }

        $response = $this->httpPost($url, $data);
        
        return $response && isset($response['success']) && $response['success'];
    }

    /**
     * 统一退出登录
     * 
     * @param string $token 用户登录凭证
     * @return bool 是否成功
     */
    public function logout($token = null)
    {
        $url = $this->apiUrl . '/api/sso/logout';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }

        $response = $this->httpPost($url, $data);
        
        return $response && isset($response['success']) && $response['success'];
    }

    /**
     * HTTP POST请求
     */
    private function httpPost($url, $data)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded',
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            return json_decode($response, true);
        }
        
        return null;
    }
}
```

### 2. 在业务网站中使用

#### 2.1 初始化客户端

```php
<?php
// 引入客户端类
require_once 'UserCenterClient.php';

// 初始化客户端
$userCenter = new UserCenterClient(
    USER_CENTER_API_URL,
    APP_ID,
    APP_SECRET
);
```

#### 2.2 检查用户登录状态

```php
<?php
// 从Session或Cookie获取用户Token
session_start();
$token = $_SESSION['user_token'] ?? null;

// 验证登录状态
$userInfo = $userCenter->verifyLogin($token);

if ($userInfo) {
    // 用户已登录
    echo "欢迎，{$userInfo['username']}";
    $_SESSION['user_id'] = $userInfo['user_id'];
    $_SESSION['username'] = $userInfo['username'];
} else {
    // 用户未登录，跳转到用户中心登录
    $loginUrl = USER_CENTER_API_URL . '/login?redirect_url=' . urlencode($_SERVER['REQUEST_URI']);
    header("Location: {$loginUrl}");
    exit;
}
```

#### 2.3 自动登录（SSO）

```php
<?php
// 在业务网站首页或需要登录的页面
session_start();

// 如果本地没有登录状态，尝试从用户中心获取
if (!isset($_SESSION['user_id'])) {
    // 尝试从Cookie获取Token（如果用户中心设置了跨域Cookie）
    $token = $_COOKIE['user_center_token'] ?? null;
    
    if ($token) {
        $userInfo = $userCenter->verifyLogin($token);
        
        if ($userInfo) {
            // 自动登录成功
            $_SESSION['user_id'] = $userInfo['user_id'];
            $_SESSION['username'] = $userInfo['username'];
            $_SESSION['user_token'] = $token;
        }
    }
}
```

#### 2.4 发送活动心跳

```php
<?php
// 在用户活动时发送心跳（例如：每5分钟）
session_start();

if (isset($_SESSION['user_id'])) {
    // 检查上次心跳时间
    $lastHeartbeat = $_SESSION['last_heartbeat'] ?? 0;
    $currentTime = time();
    
    // 每5分钟发送一次心跳
    if (($currentTime - $lastHeartbeat) >= 300) {
        $token = $_SESSION['user_token'] ?? null;
        $userCenter->sendHeartbeat($_SESSION['user_id'], $token);
        $_SESSION['last_heartbeat'] = $currentTime;
    }
}
```

#### 2.5 统一退出登录

```php
<?php
// 退出登录
session_start();

$token = $_SESSION['user_token'] ?? null;

// 调用用户中心退出接口
$userCenter->logout($token);

// 清除本地Session
session_destroy();

// 跳转到首页
header("Location: /");
exit;
```

## JavaScript示例代码

### 1. 前端SSO客户端

```javascript
/**
 * 用户中心SSO客户端
 */
class UserCenterClient {
    constructor(apiUrl, appId, appSecret) {
        this.apiUrl = apiUrl.replace(/\/$/, '');
        this.appId = appId;
        this.appSecret = appSecret;
    }

    /**
     * 验证登录状态
     */
    async verifyLogin(token = null) {
        const url = `${this.apiUrl}/api/sso/verify`;
        
        const data = {
            app_id: this.appId,
            app_secret: this.appSecret,
        };
        
        if (token) {
            data.token = token;
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data),
            });
            
            const result = await response.json();
            
            if (result.success) {
                return result.data;
            }
            
            return null;
        } catch (error) {
            console.error('验证登录状态失败:', error);
            return null;
        }
    }

    /**
     * 发送活动心跳
     */
    async sendHeartbeat(userId, token = null) {
        const url = `${this.apiUrl}/api/sso/heartbeat`;
        
        const data = {
            app_id: this.appId,
            app_secret: this.appSecret,
            user_id: userId,
        };
        
        if (token) {
            data.token = token;
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data),
            });
            
            const result = await response.json();
            return result.success;
        } catch (error) {
            console.error('发送心跳失败:', error);
            return false;
        }
    }

    /**
     * 退出登录
     */
    async logout(token = null) {
        const url = `${this.apiUrl}/api/sso/logout`;
        
        const data = {
            app_id: this.appId,
            app_secret: this.app_secret,
        };
        
        if (token) {
            data.token = token;
        }

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data),
            });
            
            const result = await response.json();
            return result.success;
        } catch (error) {
            console.error('退出登录失败:', error);
            return false;
        }
    }
}
```

### 2. 在业务网站中使用

```javascript
// 初始化客户端
const userCenter = new UserCenterClient(
    'http://usercenter.example.com',
    'your_app_id',
    'your_app_secret'
);

// 检查登录状态
async function checkLogin() {
    const token = localStorage.getItem('user_token');
    const userInfo = await userCenter.verifyLogin(token);
    
    if (userInfo) {
        // 用户已登录
        console.log('用户已登录:', userInfo);
        return userInfo;
    } else {
        // 用户未登录，跳转到用户中心
        const redirectUrl = encodeURIComponent(window.location.href);
        window.location.href = `http://usercenter.example.com/login?redirect_url=${redirectUrl}`;
        return null;
    }
}

// 定期发送心跳（每5分钟）
let heartbeatInterval = null;

function startHeartbeat(userId, token) {
    // 立即发送一次
    userCenter.sendHeartbeat(userId, token);
    
    // 每5分钟发送一次
    heartbeatInterval = setInterval(() => {
        userCenter.sendHeartbeat(userId, token);
    }, 5 * 60 * 1000);
}

function stopHeartbeat() {
    if (heartbeatInterval) {
        clearInterval(heartbeatInterval);
        heartbeatInterval = null;
    }
}

// 退出登录
async function logout() {
    const token = localStorage.getItem('user_token');
    await userCenter.logout(token);
    
    // 清除本地存储
    localStorage.removeItem('user_token');
    localStorage.removeItem('user_id');
    localStorage.removeItem('username');
    
    // 停止心跳
    stopHeartbeat();
    
    // 跳转到首页
    window.location.href = '/';
}

// 页面加载时检查登录状态
window.addEventListener('DOMContentLoaded', async () => {
    const userInfo = await checkLogin();
    
    if (userInfo) {
        const token = localStorage.getItem('user_token');
        startHeartbeat(userInfo.user_id, token);
    }
});
```

## CodeIgniter 4示例代码

### 1. SSO客户端库

```php
<?php

namespace App\Libraries;

/**
 * 用户中心SSO客户端库
 */
class UserCenterClient
{
    private $apiUrl;
    private $appId;
    private $appSecret;
    private $client;

    public function __construct()
    {
        $this->apiUrl = getenv('USER_CENTER_API_URL') ?: 'http://usercenter.example.com';
        $this->appId = getenv('APP_ID');
        $this->appSecret = getenv('APP_SECRET');
        $this->client = \Config\Services::curlrequest();
    }

    /**
     * 验证登录状态
     * 
     * @param string|null $token Session ID或JWT Token
     * @param bool $debug 是否启用调试模式
     * @return array|null 返回用户信息或null
     */
    public function verifyLogin(?string $token = null, bool $debug = false): ?array
    {
        $url = $this->apiUrl . '/api/sso/verify';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }
        
        // 启用调试模式
        if ($debug || ENVIRONMENT === 'development') {
            $data['debug'] = 1;
        }

        try {
            $response = $this->client->post($url, [
                'form_params' => $data,
            ]);
            
            $result = json_decode($response->getBody(), true);
            
            // 记录调试信息
            if (isset($result['debug'])) {
                log_message('debug', 'SSO验证调试信息: ' . json_encode($result['debug'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                
                // 开发环境直接输出
                if (ENVIRONMENT === 'development') {
                    echo '<div style="background: #f0f0f0; padding: 10px; margin: 10px 0; border: 1px solid #ccc;">';
                    echo '<h3>SSO调试信息</h3>';
                    echo '<pre>' . print_r($result['debug'], true) . '</pre>';
                    echo '</div>';
                }
            }
            
            if (isset($result['success']) && $result['success']) {
                return $result['data'];
            } else {
                // 记录失败原因
                $message = $result['message'] ?? '未知错误';
                log_message('debug', 'SSO验证失败: ' . $message);
            }
        } catch (\Exception $e) {
            log_message('error', 'SSO验证异常: ' . $e->getMessage());
            log_message('error', 'SSO验证堆栈: ' . $e->getTraceAsString());
        }
        
        return null;
    }

    /**
     * 发送心跳
     */
    public function sendHeartbeat(int $userId, ?string $token = null): bool
    {
        $url = $this->apiUrl . '/api/sso/heartbeat';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
            'user_id' => $userId,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }

        try {
            $response = $this->client->post($url, [
                'form_params' => $data,
            ]);
            
            $result = json_decode($response->getBody(), true);
            return isset($result['success']) && $result['success'];
        } catch (\Exception $e) {
            log_message('error', '心跳发送失败: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * 退出登录
     */
    public function logout(?string $token = null): bool
    {
        $url = $this->apiUrl . '/api/sso/logout';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
        ];
        
        if ($token) {
            $data['token'] = $token;
        }

        try {
            $response = $this->client->post($url, [
                'form_params' => $data,
            ]);
            
            $result = json_decode($response->getBody(), true);
            return isset($result['success']) && $result['success'];
        } catch (\Exception $e) {
            log_message('error', '退出登录失败: ' . $e->getMessage());
            return false;
        }
    }
}
```

### 2. 在控制器中使用

```php
<?php

namespace App\Controllers;

use App\Libraries\UserCenterClient;

class Home extends BaseController
{
    protected $userCenter;

    public function __construct()
    {
        $this->userCenter = new UserCenterClient();
    }

    public function index()
    {
        // 检查登录状态
        // 优先使用Session ID（从登录回调中获取）
        $sessionId = session()->get('user_center_session_id');
        // 如果没有Session ID，尝试使用JWT Token
        $token = $sessionId ?: session()->get('user_token');
        
        // 启用调试模式（开发环境）
        $debug = ENVIRONMENT === 'development';
        $userInfo = $this->userCenter->verifyLogin($token, $debug);
        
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
    
    /**
     * 登录回调页面
     * 用户从用户中心登录后，会跳转回此页面，URL中带有token参数
     * 
     * 流程说明：
     * 1. 用户在业务网站点击登录，跳转到用户中心
     * 2. 用户在用户中心登录成功
     * 3. 用户中心重定向回业务网站，URL格式：/auth/loginback?token=xxx&redirect_url=xxx
     * 4. 业务网站验证token，创建本地Session，实现同步登录
     */
    public function loginCallback()
    {
        // 优先获取JWT Token（推荐方式）
        $jwtToken = $this->request->getGet('token');
        
        // 兼容旧版本：如果没有JWT Token，尝试获取Session ID（不推荐）
        $sessionId = $this->request->getGet('session_id');
        
        if ($jwtToken) {
            // 使用JWT Token验证登录状态（推荐）
            // 注意：JWT Token应该通过Authorization头传递，但这里为了兼容URL传递
            $userInfo = $this->userCenter->verifyLogin('Bearer ' . $jwtToken);
            
            if ($userInfo) {
                // 登录成功，保存到本地Session
                session()->set([
                    'user_id' => $userInfo['user_id'],
                    'username' => $userInfo['username'],
                    'user_token' => $jwtToken, // 保存JWT Token
                ]);
                
                // 清除URL中的token参数，避免泄露
                $redirectUrl = $this->request->getGet('redirect_url') ?: '/';
                // 移除token和session_id参数
                $redirectUrl = preg_replace('/[?&]token=[^&]*/', '', $redirectUrl);
                $redirectUrl = preg_replace('/[?&]session_id=[^&]*/', '', $redirectUrl);
                
                // 跳转到原始页面或首页
                return redirect()->to($redirectUrl);
            }
        } elseif ($sessionId) {
            // 使用Session ID验证（不推荐，仅用于兼容）
            $userInfo = $this->userCenter->verifyLogin($sessionId);
            
            if ($userInfo) {
                // 登录成功，保存到本地Session
                session()->set([
                    'user_id' => $userInfo['user_id'],
                    'username' => $userInfo['username'],
                    'user_center_session_id' => $sessionId,
                ]);
                
                // 清除URL中的session_id参数
                $redirectUrl = $this->request->getGet('redirect_url') ?: '/';
                $redirectUrl = preg_replace('/[?&]token=[^&]*/', '', $redirectUrl);
                $redirectUrl = preg_replace('/[?&]session_id=[^&]*/', '', $redirectUrl);
                
                // 跳转到原始页面或首页
                return redirect()->to($redirectUrl);
            }
        }
        
        // 登录失败，跳转到登录页
        return redirect()->to('/login')->with('error', '登录验证失败，请重新登录');
    }

    public function logout()
    {
        $token = session()->get('user_token');
        $this->userCenter->logout($token);
        
        session()->destroy();
        
        return redirect()->to('/');
    }
}
```

## 注意事项

1. **安全性**：
   - `app_secret` 应该存储在服务器端，不要暴露在前端代码中
   - 使用HTTPS协议传输数据
   - 定期更新 `app_secret`

2. **心跳频率**：
   - 推荐每5分钟发送一次心跳
   - 不要过于频繁，避免服务器压力

3. **Token管理**：
   - Token应该安全存储（Session或加密Cookie）
   - 定期刷新Token
   - 退出登录时清除Token

4. **错误处理**：
   - 网络错误时应该有重试机制
   - 登录状态验证失败时应该跳转到登录页面

5. **跨域问题**：
   - 如果业务网站和用户中心不在同一域名，需要配置CORS
   - 或者使用代理方式调用API

