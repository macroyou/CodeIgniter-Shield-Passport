<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\UserModel;
use CodeIgniter\Shield\Authentication\Authenticators\Session;
use CodeIgniter\Shield\Authentication\Authenticators\JWT;
use App\Models\UserLoginLogModel;
use App\Models\UserActivityModel;
use CodeIgniter\API\ResponseTrait;

/**
 * Auth API Controller
 * 前端API控制器，用于H5/APP调用
 */
class AuthApiController extends BaseController
{
    use ResponseTrait;

    protected UserModel $userModel;
    protected UserLoginLogModel $loginLogModel;
    protected UserActivityModel $activityModel;

    public function __construct()
    {
        // 使用自定义的UserModel
        $this->userModel = model(\App\Models\UserModel::class);
        $this->loginLogModel = new UserLoginLogModel();
        $this->activityModel = new UserActivityModel();
    }

    /**
     * 用户注册
     * POST /api/auth/register
     */
    public function register(): ResponseInterface
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        if (!$username || !$password) {
            return $this->fail('用户名和密码不能为空', 400);
        }

        // 验证用户名格式
        $validation = \Config\Services::validation();
        $validation->setRules([
            'username' => 'required|max_length[30]|min_length[3]|regex_match[/\A[a-zA-Z0-9\.]+\z/]',
            'password' => 'required|min_length[8]',
        ]);

        if (!$validation->run($this->request->getPost())) {
            return $this->fail($validation->getErrors(), 400);
        }

        try {
            // 创建用户
            $user = $this->userModel->createNewUser([
                'username' => $username,
                'password' => $password,
            ]);

            $this->userModel->save($user);
            $user = $this->userModel->findById($this->userModel->getInsertID());

            // 添加到默认组
            $this->userModel->addToDefaultGroup($user);

            // 激活用户
            $user->activate();
            $this->userModel->save($user);

            // 生成JWT Token
            $jwtManager = service('jwtmanager');
            $token = $jwtManager->generateToken($user);

            return $this->respond([
                'success' => true,
                'message' => '注册成功',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                    ],
                    'token' => $token,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->fail('注册失败：' . $e->getMessage(), 500);
        }
    }

    /**
     * 用户登录
     * POST /api/auth/login
     */
    public function login(): ResponseInterface
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');
        $rememberMe = (bool) $this->request->getPost('remember_me');

        if (!$username || !$password) {
            return $this->fail('用户名和密码不能为空', 400);
        }

        // 使用Session认证器验证用户名密码
        $session = auth('session');
        $result = $session->attempt([
            'username' => $username,
            'password' => $password,
        ]);

        if (!$result->isOK()) {
            return $this->fail('登录失败：' . $result->reason(), 401);
        }

        $user = $session->user();
        
        // 生成JWT Token
        $jwtManager = service('jwtmanager');
        // 如果记住登录状态，设置更长的过期时间
        $ttl = $rememberMe ? (30 * DAY) : null; // 记住登录状态30天，否则使用默认时间
        $token = $jwtManager->generateToken($user, [], $ttl);

        // 记录登录日志
        $this->loginLogModel->insert([
            'user_id'    => $user->id,
            'app_id'     => null,
            'login_ip'   => $this->request->getIPAddress(),
            'login_time' => date('Y-m-d H:i:s'),
            'remember_me' => $rememberMe ? 1 : 0,
        ]);

        // 更新用户最后活动时间
        $this->userModel->update($user->id, [
            'last_activity_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->respond([
            'success' => true,
            'message' => '登录成功',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'username' => $user->username,
                ],
                'token' => $token,
            ],
        ]);
    }

    /**
     * 获取当前用户信息
     * GET /api/auth/user
     */
    public function user(): ResponseInterface
    {
        // 设置CORS头，允许跨域访问
        $origin = $this->request->getHeaderLine('Origin');
        if ($origin) {
            $this->response->setHeader('Access-Control-Allow-Origin', $origin);
            $this->response->setHeader('Access-Control-Allow-Credentials', 'true');
            $this->response->setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
            $this->response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        }
        
        // 处理OPTIONS预检请求
        if ($this->request->getMethod() === 'OPTIONS' || $this->request->is('options')) {
            return $this->response->setStatusCode(204);
        }
        
        $token = $this->request->getHeaderLine('Authorization');
        
        if (strpos($token, 'Bearer ') !== 0) {
            return $this->fail('未提供有效的认证Token', 401);
        }

        $jwtToken = substr($token, 7);
        try {
            $jwt = auth('jwt');
            $result = $jwt->attempt(['token' => $jwtToken]);
            if (!$result->isOK()) {
                return $this->fail('Token验证失败：' . $result->reason(), 401);
            }

            $user = $jwt->getUser();
            
            if (!$user) {
                return $this->fail('用户信息获取失败', 401);
            }
            
            // 从数据库获取完整的用户信息（包括 last_activity_at 和 created_at）
            $userData = $this->userModel->findById($user->id);
            
            if (!$userData) {
                return $this->fail('用户信息获取失败', 401);
            }
            
            // 格式化日期字段为字符串
            $lastActivityAt = null;
            if ($userData->last_activity_at) {
                $lastActivityAt = is_string($userData->last_activity_at) 
                    ? $userData->last_activity_at 
                    : $userData->last_activity_at->format('Y-m-d H:i:s');
            } elseif ($userData->last_active) {
                $lastActivityAt = is_string($userData->last_active) 
                    ? $userData->last_active 
                    : $userData->last_active->format('Y-m-d H:i:s');
            }
            
            $createdAt = null;
            if ($userData->created_at) {
                $createdAt = is_string($userData->created_at) 
                    ? $userData->created_at 
                    : $userData->created_at->format('Y-m-d H:i:s');
            }
            
            return $this->respond([
                'success' => true,
                'data' => [
                    'id' => $userData->id,
                    'username' => $userData->username,
                    'last_activity_at' => $lastActivityAt,
                    'created_at' => $createdAt,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->fail('Token验证失败：' . $e->getMessage(), 401);
        }
    }

    /**
     * 刷新Token
     * POST /api/auth/refresh
     */
    public function refresh(): ResponseInterface
    {
        $token = $this->request->getHeaderLine('Authorization');
        
        if (strpos($token, 'Bearer ') !== 0) {
            return $this->fail('未提供有效的认证Token', 401);
        }

        $jwtToken = substr($token, 7);
        try {
            $jwt = auth('jwt');
            $result = $jwt->attempt(['token' => $jwtToken]);
            if (!$result->isOK()) {
                return $this->fail('Token验证失败：' . $result->reason(), 401);
            }

            $user = $jwt->getUser();
            if (!$user) {
                return $this->fail('用户信息获取失败', 401);
            }
            
            $jwtManager = service('jwtmanager');
            $newToken = $jwtManager->generateToken($user);

            return $this->respond([
                'success' => true,
                'message' => 'Token刷新成功',
                'data' => [
                    'token' => $newToken,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->fail('Token刷新失败：' . $e->getMessage(), 401);
        }
    }

    /**
     * 退出登录
     * POST /api/auth/logout
     */
    public function logout(): ResponseInterface
    {
        $token = $this->request->getHeaderLine('Authorization');
        
        if (strpos($token, 'Bearer ') === 0) {
            $jwtToken = substr($token, 7);
            try {
                $jwt = auth('jwt');
                $result = $jwt->attempt(['token' => $jwtToken]);
                if ($result->isOK()) {
                    $user = $jwt->getUser();
                    
                    if ($user) {
                        // 记录退出时间
                        $this->loginLogModel->where('user_id', $user->id)
                            ->where('logout_time', null)
                            ->orderBy('login_time', 'DESC')
                            ->limit(1)
                            ->set('logout_time', date('Y-m-d H:i:s'))
                            ->update();
                    }
                }
            } catch (\Exception $e) {
                // 忽略错误
            }
        }

        auth()->logout();

        return $this->respond([
            'success' => true,
            'message' => '退出登录成功',
        ]);
    }
}

