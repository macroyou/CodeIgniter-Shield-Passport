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
        $this->apiUrl = getenv('USER_CENTER_API_URL') ?: 'http://usercenter.sso.my';
        $this->appId = getenv('APP_ID');
        $this->appSecret = getenv('APP_SECRET');
        $this->client = \Config\Services::curlrequest();
    }

    /**
     * 验证登录状态
     * 
     * @param string|null $token JWT Token（推荐）或Session ID（不推荐，仅用于兼容）
     *                           如果是JWT Token，应该以'Bearer '开头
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
        
        // 如果提供了Token，优先通过Authorization头传递（更安全）
        // 如果没有Bearer前缀，则通过POST参数传递（兼容旧版本）
        if ($token) {
            if (strpos($token, 'Bearer ') === 0) {
                // JWT Token，通过Authorization头传递
                $headers = ['Authorization' => $token];
            } else {
                // Session ID或没有Bearer前缀的Token，通过POST参数传递
                $data['token'] = $token;
                $headers = [];
            }
        } else {
            $headers = [];
        }
        
        // 启用调试模式
        if ($debug || ENVIRONMENT === 'development') {
            $data['debug'] = 1;
        }

        try {
            $options = [
                'form_params' => $data,
            ];
            
            // 如果有Authorization头，添加到请求中
            if (!empty($headers)) {
                $options['headers'] = $headers;
            }
            
            $response = $this->client->post($url, $options);
            
            $result = json_decode($response->getBody(), true);
            
            // 记录调试信息
            if (isset($result['debug'])) {
                log_message('debug', 'SSO验证调试信息: ' . json_encode($result['debug'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
                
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
     * 
     * @param string|null $token JWT Token（推荐）或Session ID（不推荐，仅用于兼容）
     *                           如果是JWT Token，应该以'Bearer '开头
     * @return bool 是否成功
     */
    public function logout(?string $token = null): bool
    {
        $url = $this->apiUrl . '/api/sso/logout';
        
        $data = [
            'app_id' => $this->appId,
            'app_secret' => $this->appSecret,
        ];
        
        $headers = [];
        
        // 如果提供了Token，优先通过Authorization头传递（更安全）
        // 如果没有Bearer前缀，则通过POST参数传递（兼容旧版本）
        if ($token) {
            if (strpos($token, 'Bearer ') === 0) {
                // JWT Token，通过Authorization头传递
                $headers['Authorization'] = $token;
            } else {
                // Session ID或没有Bearer前缀的Token，通过POST参数传递
                $data['token'] = $token;
            }
        }

        try {
            $options = [
                'form_params' => $data,
            ];
            
            // 如果有Authorization头，添加到请求中
            if (!empty($headers)) {
                $options['headers'] = $headers;
            }
            
            $response = $this->client->post($url, $options);
            
            $result = json_decode($response->getBody(), true);
            
            if (isset($result['success']) && $result['success']) {
                return true;
            } else {
                $message = $result['message'] ?? '未知错误';
                log_message('debug', '退出登录失败: ' . $message);
                return false;
            }
        } catch (\Exception $e) {
            log_message('error', '退出登录异常: ' . $e->getMessage());
            log_message('error', '退出登录堆栈: ' . $e->getTraceAsString());
            return false;
        }
    }
}