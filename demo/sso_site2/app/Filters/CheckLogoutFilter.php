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

        // 准备Token（JWT Token需要Bearer前缀）
        if ($isJwtToken && strpos($token, 'Bearer ') !== 0) {
            $tokenWithBearer = 'Bearer ' . $token;
        } else {
            $tokenWithBearer = $token;
        }

        // 调用用户中心验证登录状态
        // 注意：这里会调用用户中心的verify接口，可能会影响性能
        // 但为了实时同步退出状态，这是必要的
        // 如果担心性能，可以考虑：
        // 1. 使用缓存（但可能不够实时）
        // 2. 只在特定路由上使用Filter
        // 3. 使用心跳机制定期检查（但退出时可能不够及时）
        $userCenter = new UserCenterClient();
        
        // 不启用调试模式（避免输出调试信息）
        $userInfo = $userCenter->verifyLogin($tokenWithBearer, false);
        
        // 如果用户中心返回未登录，清除业务网站的Session
        if (!$userInfo) {
            // 用户中心已退出，清除业务网站的Session
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            }
            
            // 设置cookie标记，通知前端清除localStorage
            // 前端页面加载时会检查这个cookie，如果有则清除localStorage
            // 注意：HttpOnly必须设置为false，否则JavaScript无法读取
            // 注意：domain设置为空字符串，使用当前域名，方便前端清除
            helper('cookie');
            set_cookie('sso_clear_cache', '1', 60, '', '/', '', null, false); // 60秒过期，HttpOnly=false，domain使用当前域名
            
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

