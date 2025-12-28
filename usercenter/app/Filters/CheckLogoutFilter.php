<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * 检查退出登录状态Filter
 * 在每次请求时检查用户是否已经被退出登录
 * 1. 检查退出时间是否在最后活动时间之后，自动清除Session
 * 2. 检查活动时间是否超过默认退出时间（未记住登录时），自动退出
 * 3. 更新用户活动时间（last_activity_at）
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

        // 只检查Session认证（Web访问）
        if (!auth('session')->loggedIn()) {
            return;
        }

        $user = auth('session')->user();
        if (!$user) {
            return;
        }

        // 检查共享Cookie是否存在
        // 如果共享Cookie不存在，说明用户已退出（可能是从其他网站退出）
        $cookieConfig = config('Cookie');
        $cookiePrefix = $cookieConfig->prefix ?? '';
        $cookieName = $cookiePrefix . 'sso_login_token';
        
        $ssoToken = $request->getCookie($cookieName);
        
        // 如果没有找到带前缀的Cookie，尝试不带前缀的
        if (!$ssoToken) {
            $ssoToken = $request->getCookie('sso_login_token');
        }
        
        // 如果共享Cookie不存在，说明用户已退出，清除Session
        if (!$ssoToken) {
            log_message('debug', 'CheckLogoutFilter（用户中心）：检测到共享Cookie不存在，用户已退出，清除Session');
            
            // 记录退出时间
            $loginLogModel = new \App\Models\UserLoginLogModel();
            $loginLogModel->where('user_id', $user->id)
                ->where('logout_time', null)
                ->orderBy('login_time', 'DESC')
                ->limit(1)
                ->set('logout_time', date('Y-m-d H:i:s'))
                ->update();
            
            // 清除Session
            auth('session')->logout();
            return;
        }

        // 检查用户是否已经被退出登录
        // 通过检查user_login_logs表中的退出时间
        $loginLogModel = new \App\Models\UserLoginLogModel();
        
        // 获取用户最近的登录记录（未退出的）
        $latestLogin = $loginLogModel->where('user_id', $user->id)
            ->where('logout_time', null)
            ->orderBy('login_time', 'DESC')
            ->first();

        // 如果没有未退出的登录记录，检查是否有已退出的记录
        if (!$latestLogin) {
            // 检查是否有已退出的登录记录
            $latestLogout = $loginLogModel->where('user_id', $user->id)
                ->where('logout_time IS NOT NULL')
                ->orderBy('logout_time', 'DESC')
                ->first();

            if ($latestLogout) {
                // 用户已经被退出，清除Session
                auth('session')->logout();
                return;
            }
        } else {
            // 有未退出的登录记录，检查退出时间是否在最后活动时间之后
            $lastActivity = $user->last_activity_at ?? $user->last_active;
            
            if ($lastActivity) {
                // 检查是否有退出时间在最后活动时间之后的记录
                // 这意味着用户在最后活动之后被退出了
                $logoutAfterActivity = $loginLogModel->where('user_id', $user->id)
                    ->where('logout_time >', $lastActivity)
                    ->orderBy('logout_time', 'DESC')
                    ->first();

                if ($logoutAfterActivity) {
                    // 用户已经被退出，清除Session
                    auth('session')->logout();
                    return;
                }
            }

            // 检查自动退出（基于活动时间）
            // 只有在未记住登录状态时才检查
            $rememberMe = $latestLogin['remember_me'] == 1;
            
            if (!$rememberMe) {
                $configModel = new \App\Models\SystemConfigModel();
                $defaultLogoutTime = $configModel->getDefaultLogoutTime();
                
                $lastActivity = $user->last_activity_at ?? $user->last_active;
                
                if ($lastActivity) {
                    $lastActivityTime = strtotime($lastActivity);
                    $currentTime = time();
                    
                    // 如果超过默认退出时间，自动退出
                    if (($currentTime - $lastActivityTime) > $defaultLogoutTime) {
                        log_message('info', '用户自动退出：用户ID=' . $user->id . '，最后活动时间=' . $lastActivity . '，超过默认退出时间=' . $defaultLogoutTime . '秒');
                        
                        // 记录退出时间
                        $loginLogModel->where('id', $latestLogin['id'])
                            ->set('logout_time', date('Y-m-d H:i:s'))
                            ->update();
                        
                        // 清除Session
                        auth('session')->logout();
                        return;
                    }
                }
            }
        }

        // 所有检查通过后，更新用户活动时间（last_activity_at）
        // 注意：Shield的recordActiveDate会更新last_active，但我们需要同时更新last_activity_at
        // 在before方法中更新，确保每次请求都会更新（即使后续有其他Filter拦截）
        // 使用数据库的 NOW() 函数，避免时间不一致问题
        try {
            $userModel = model(\App\Models\UserModel::class);
            $db = \Config\Database::connect();
            
            // 使用数据库的 NOW() 函数更新，确保时间一致性
            // 这样可以避免因为 Navicat 等工具刷新数据表时的时间差异问题
            $db->table('users')
                ->where('id', $user->id)
                ->update(['last_activity_at' => date('Y-m-d H:i:s')]);
            
            log_message('debug', '更新用户活动时间：用户ID=' . $user->id);
        } catch (\Exception $e) {
            // 记录错误但不影响请求处理
            log_message('error', '更新用户活动时间失败：' . $e->getMessage());
        }
    }

    /**
     * 请求处理后
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null): void
    {
        // 活动时间更新已在before方法中完成，无需在after中处理
    }
}

