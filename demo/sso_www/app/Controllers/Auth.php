<?php

namespace App\Controllers;

use App\Libraries\UserCenterClient;
use CodeIgniter\Controller;

/**
 * 登录回调控制器
 * 处理从用户中心登录成功后重定向回来的请求
 */
class Auth extends Controller
{
    protected $userCenter;
    
    public function __construct()
    {
        $this->userCenter = new UserCenterClient();
    }
    
    /**
     * 登录回调处理
     * 用户从用户中心登录成功后，会重定向到此页面，URL中带有token参数
     * 
     * GET /auth/loginback?token=xxx
     * 
     * 用于跨域网站的快捷登录（loginType=2）
     * 同域网站（loginType=1）不需要此接口，因为通过共享Cookie自动同步登录
     */
    public function loginback()
    {
        // 获取JWT Token
        $jwtToken = $this->request->getGet('token');
        
        if (!$jwtToken) {
            return redirect()->to('/')->with('error', '缺少登录凭证');
        }
        
        // 使用JWT Token验证登录状态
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
            // 移除token参数
            $redirectUrl = preg_replace('/[?&]token=[^&]*/', '', $redirectUrl);
            
            // 跳转到原始页面或首页
            return redirect()->to($redirectUrl);
        }
        
        // 登录失败，跳转到首页
        return redirect()->to('/')->with('error', '登录验证失败，请重新登录');
    }
    
    /**
     * 退出登录
     * 
     * GET /auth/logout
     * 
     * 根据配置的loginType决定退出逻辑：
     * - loginType=1（同域）：跳转到用户中心退出，用户中心会同步退出所有同域网站
     * - loginType=2（跨域）：调用用户中心退出接口，然后清除本地Session
     */
    public function logout()
    {
        $ssoConfig = config('Sso');
        
        // 同域网站：跳转到用户中心退出（用户中心会同步退出所有同域网站）
        if ($ssoConfig->loginType === 1) {
            $userCenterUrl = $ssoConfig->userCenterApiUrl;
            $logoutUrl = rtrim($userCenterUrl, '/') . '/logout';
            
            // 清除本地Session
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            }
            
            // 跳转到用户中心退出
            return redirect()->to($logoutUrl);
        }
        
        // 跨域网站：调用用户中心退出接口，然后清除本地Session
        // 优先获取JWT Token
        $token = session()->get('user_token');
        $isJwtToken = true;
        
        // 兼容旧版本：如果没有JWT Token，尝试获取Session ID
        if (!$token) {
            $token = session()->get('user_center_session_id');
            $isJwtToken = false;
        }
        
        // 如果有Token，先调用用户中心退出接口（确保用户中心同步退出）
        if ($token) {
            // 如果是JWT Token，需要添加Bearer前缀
            // 如果是Session ID，直接传递
            if ($isJwtToken) {
                // JWT Token
                $tokenWithBearer = strpos($token, 'Bearer ') === 0 ? $token : 'Bearer ' . $token;
            } else {
                // Session ID
                $tokenWithBearer = $token;
            }
            
            // 调用用户中心退出接口
            // 注意：即使调用失败，也要清除本地Session，避免用户无法退出
            try {
                $this->userCenter->logout($tokenWithBearer);
            } catch (\Exception $e) {
                // 记录错误，但不阻止本地退出
                log_message('error', '调用用户中心退出接口失败: ' . $e->getMessage());
            }
        }
        
        // 清除本地Session（先检查session是否已初始化）
        if (session_status() === PHP_SESSION_ACTIVE) {
            session()->destroy();
        }
        
        // 跳转到首页
        return redirect()->to('/');
    }
}

