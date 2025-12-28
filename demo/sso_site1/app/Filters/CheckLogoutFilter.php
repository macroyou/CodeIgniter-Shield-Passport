<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\UserCenterClient;

/**
 * 检查退出登录状态Filter
 * 在每次请求时检查用户中心的登录状态
 * 如果用户中心返回未登录，自动清除业务网站的Session
 */
class CheckLogoutFilter implements FilterInterface
{
    /**
     * 在请求处理前检查退出状态
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return;
        }

        // 检查业务网站是否有登录状态
        $token = session()->get('user_token');
        $isJwtToken = true;
        
        // 兼容旧版本：如果没有JWT Token，尝试使用Session ID
        if (!$token) {
            $token = session()->get('user_center_session_id');
            $isJwtToken = false;
        }

        // 如果没有Token，说明业务网站也没有登录，无需检查
        if (!$token) {
            return;
        }

        // 检查配置：同域网站（loginType=1）应该检查共享Cookie是否存在
        // 跨域网站（loginType=2）才需要调用用户中心verify接口
        $ssoConfig = config('Sso');
        $shouldLogout = false;
        
        if ($ssoConfig->loginType === 1) {
            // 同域网站：检查共享Cookie是否存在
            // 如果共享Cookie不存在，说明用户中心已退出
            $cookieConfig = config('Cookie');
            $cookiePrefix = $cookieConfig->prefix ?? '';
            $cookieName = $cookiePrefix . 'sso_login_token';
            
            // 调试：打印所有Cookie
            $allCookies = $request->getCookie();
            log_message('debug', 'CheckLogoutFilter：同域网站检查退出状态');
            log_message('debug', 'CheckLogoutFilter：所有Cookie名称=' . json_encode(array_keys($allCookies ?? [])));
            log_message('debug', 'CheckLogoutFilter：Cookie配置，前缀=' . ($cookiePrefix ?: '(空)') . '，domain=' . ($cookieConfig->domain ?? '(空)'));
            
            $ssoToken = $request->getCookie($cookieName);
            log_message('debug', 'CheckLogoutFilter：尝试读取Cookie，完整名称=' . $cookieName . '，存在=' . ($ssoToken ? '是（长度：' . strlen($ssoToken) . '）' : '否'));
            
            // 如果没有找到带前缀的Cookie，尝试不带前缀的
            if (!$ssoToken) {
                $ssoToken = $request->getCookie('sso_login_token');
                log_message('debug', 'CheckLogoutFilter：尝试不带前缀的Cookie名称，存在=' . ($ssoToken ? '是（长度：' . strlen($ssoToken) . '）' : '否'));
            }
            
            // 如果共享Cookie不存在，说明用户中心已退出
            if (!$ssoToken) {
                log_message('debug', 'CheckLogoutFilter：同域网站检测到共享Cookie不存在，用户中心已退出，准备清除本地Session');
                $shouldLogout = true;
            } else {
                log_message('debug', 'CheckLogoutFilter：同域网站检测到共享Cookie存在，用户中心仍登录，无需退出');
            }
        } else {
            // 跨域网站：调用用户中心verify接口检查登录状态
            // 准备Token（JWT Token需要Bearer前缀）
            if ($isJwtToken && strpos($token, 'Bearer ') !== 0) {
                $tokenWithBearer = 'Bearer ' . $token;
            } else {
                $tokenWithBearer = $token;
            }

            // 调用用户中心验证登录状态
            $userCenter = new UserCenterClient();
            
            // 不启用调试模式（避免输出调试信息）
            $userInfo = $userCenter->verifyLogin($tokenWithBearer, false);
            
            // 如果用户中心返回未登录，清除业务网站的Session
            if (!$userInfo) {
                log_message('debug', 'CheckLogoutFilter：跨域网站检测到用户中心已退出');
                $shouldLogout = true;
            }
        }
        
        // 如果需要退出，清除业务网站的Session
        if ($shouldLogout) {
            // 用户中心已退出，清除业务网站的Session
            // 重要：需要清除所有相关的Session数据
            if (session_status() === PHP_SESSION_ACTIVE) {
                // 清除所有Session数据（包括登录相关的所有数据）
                session()->remove('user_id');
                session()->remove('username');
                session()->remove('user_token');
                session()->remove('user_center_session_id');
                
                // 重要：确保Session数据被立即清除
                // 使用destroy()方法完全销毁Session，然后重新启动
                session()->destroy();
                
                // 重新启动Session（用于后续的flash消息等）
                session()->start();
                
                log_message('debug', 'CheckLogoutFilter：已清除业务网站Session，Session已销毁并重新启动');
            }
            
            // 设置cookie标记，通知前端清除localStorage
            // 前端页面加载时会检查这个cookie，如果有则清除localStorage
            // 注意：HttpOnly必须设置为false，否则JavaScript无法读取
            // 注意：domain设置为空字符串，使用当前域名，方便前端清除
            helper('cookie');
            set_cookie('sso_clear_cache', '1', 60, '', '/', '', null, false); // 60秒过期，HttpOnly=false，domain使用当前域名
            
            log_message('debug', 'CheckLogoutFilter：已清除业务网站Session，用户已退出');
            
            // 如果是AJAX请求，返回JSON响应
            if ($request->isAJAX()) {
                return service('response')->setJSON([
                    'success' => false,
                    'message' => '登录状态已失效，请重新登录',
                    'redirect' => '/',
                    'clear_sso_cache' => true, // 标记需要清除localStorage
                ])->setStatusCode(401);
            }
            
            // 普通请求，继续处理（让控制器决定如何处理）
            // 注意：不清除Session后立即重定向，让控制器自然处理未登录状态
        }
    }

    /**
     * 请求处理后
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // 无需处理
    }
}

