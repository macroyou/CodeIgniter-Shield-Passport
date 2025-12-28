<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Libraries\UserCenterClient;

/**
 * 检查登录状态Filter
 * 用于同域网站：检查共享Cookie，如果用户中心已登录，自动同步到业务网站
 */
class CheckLoginFilter implements FilterInterface
{
    /**
     * 在请求处理前检查登录状态
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return;
        }

        // 检查配置：只有同域网站（loginType=1）才需要检查共享Cookie
        $ssoConfig = config('Sso');
        log_message('debug', 'CheckLoginFilter：检查登录状态，loginType=' . $ssoConfig->loginType);
        
        if ($ssoConfig->loginType !== 1) {
            log_message('debug', 'CheckLoginFilter：不是同域网站（loginType=' . $ssoConfig->loginType . '），跳过检查');
            return; // 跨域网站不需要检查共享Cookie
        }

        // 如果业务网站已经有session，跳过检查
        // 注意：需要先检查Session是否真的存在且有效
        $existingToken = session()->get('user_token');
        if ($existingToken) {
            // 如果存在token，还需要检查共享Cookie是否存在
            // 如果共享Cookie不存在，说明用户中心已退出，应该清除本地Session
            $cookieConfig = config('Cookie');
            $cookiePrefix = $cookieConfig->prefix ?? '';
            $cookieName = $cookiePrefix . 'sso_login_token';
            $ssoToken = $request->getCookie($cookieName);
            
            // 如果没有找到带前缀的Cookie，尝试不带前缀的
            if (!$ssoToken) {
                $ssoToken = $request->getCookie('sso_login_token');
            }
            
            // 如果共享Cookie不存在，说明用户中心已退出，清除本地Session
            if (!$ssoToken) {
                log_message('debug', 'CheckLoginFilter：检测到共享Cookie不存在，但本地Session存在，清除本地Session');
                session()->remove('user_id');
                session()->remove('username');
                session()->remove('user_token');
                session()->remove('user_center_session_id');
                // 不销毁Session，让CheckLogoutFilter处理
                return;
            }
            
            log_message('debug', 'CheckLoginFilter：业务网站已有登录状态，且共享Cookie存在，跳过检查');
            return;
        }
        
        // 检查共享Cookie（同域网站场景）
        // 注意：需要考虑Cookie前缀
        $cookieConfig = config('Cookie');
        $cookiePrefix = $cookieConfig->prefix ?? '';
        $cookieName = $cookiePrefix . 'sso_login_token';
        
        $ssoToken = $request->getCookie($cookieName);
        log_message('debug', 'CheckLoginFilter：检查共享Cookie，完整名称=' . $cookieName . '，前缀=' . ($cookiePrefix ?: '(空)'));
        log_message('debug', 'CheckLoginFilter：Cookie存在=' . ($ssoToken ? '是（长度：' . strlen($ssoToken) . '）' : '否'));
        
        // 如果没有找到带前缀的Cookie，尝试不带前缀的（兼容旧版本）
        if (!$ssoToken) {
            $ssoToken = $request->getCookie('sso_login_token');
            log_message('debug', 'CheckLoginFilter：尝试不带前缀的Cookie名称，存在=' . ($ssoToken ? '是' : '否'));
        }
        
        // 调试：打印所有Cookie（仅用于调试）
        $allCookies = $request->getCookie();
        log_message('debug', 'CheckLoginFilter：所有Cookie名称=' . json_encode(array_keys($allCookies ?? [])));
        
        if ($ssoToken) {
            log_message('debug', 'CheckLoginFilter：找到共享Cookie，开始验证Token');
            log_message('debug', 'CheckLoginFilter：Token值（前50字符）=' . substr($ssoToken, 0, 50));
            
            // 验证Token并获取用户信息
            $userCenter = new UserCenterClient();
            $userInfo = $userCenter->verifyLogin('Bearer ' . $ssoToken);
            
            if ($userInfo) {
                log_message('debug', 'CheckLoginFilter：Token验证成功，用户信息=' . json_encode($userInfo));
                
                // 用户中心已登录，同步到业务网站
                session()->set([
                    'user_id' => $userInfo['user_id'],
                    'username' => $userInfo['username'],
                    'user_token' => $ssoToken,
                ]);
                
                log_message('debug', 'CheckLoginFilter：登录状态已同步到业务网站，用户ID=' . $userInfo['user_id']);
            } else {
                log_message('warning', 'CheckLoginFilter：Token验证失败，无法同步登录');
            }
        } else {
            log_message('debug', 'CheckLoginFilter：未找到共享Cookie，用户中心可能未登录或Cookie未正确设置');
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

