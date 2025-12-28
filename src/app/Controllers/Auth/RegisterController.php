<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use CodeIgniter\Shield\Controllers\RegisterController as ShieldRegisterController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\VerificationCodeService;
use App\Models\UserModel;
use App\Models\UserLoginLogModel;
use App\Libraries\AccountIdentifier;

/**
 * Extended Register Controller
 * 扩展Shield的注册控制器，添加手机号和邮箱注册功能
 */
class RegisterController extends ShieldRegisterController
{
    protected VerificationCodeService $codeService;
    protected UserModel $userModel;
    protected UserLoginLogModel $loginLogModel;
    
    public function __construct()
    {
        $this->codeService = new VerificationCodeService();
        $this->userModel = model(UserModel::class);
        $this->loginLogModel = new UserLoginLogModel();
    }
    
    /**
     * 发送注册验证码
     * POST /auth/send-register-code
     */
    public function sendRegisterCode(): ResponseInterface
    {
        $type = $this->request->getPost('type'); // phone 或 email
        $phone = $this->request->getPost('phone');
        $email = $this->request->getPost('email');
        
        // 验证参数
        if ($type === 'phone' && !$phone) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '手机号不能为空',
            ])->setStatusCode(400);
        }
        
        if ($type === 'email' && !$email) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '邮箱不能为空',
            ])->setStatusCode(400);
        }
        
        $target = $type === 'phone' ? $phone : $email;
        
        // 检查是否已注册
        if ($type === 'phone') {
            $exists = $this->userModel->findByPhone($target);
        } else {
            $exists = $this->userModel->findByEmail($target);
        }
        
        if ($exists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '该' . ($type === 'phone' ? '手机号' : '邮箱') . '已被注册',
            ])->setStatusCode(400);
        }
        
        try {
            $result = $this->codeService->generateCode($type, $target, 'register');
            
            return $this->response->setJSON([
                'success' => true,
                'message' => '验证码已发送',
                'data' => [
                    'expires_in' => $result['expires_in'],
                ],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '发送验证码失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
    
    /**
     * 手机号注册
     * POST /auth/register-by-phone
     */
    public function registerByPhone(): ResponseInterface
    {
        $phone = $this->request->getPost('phone');
        $code = $this->request->getPost('code');
        
        if (!$phone || !$code) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '手机号和验证码不能为空',
            ])->setStatusCode(400);
        }
        
        // 验证验证码
        if (!$this->codeService->verifyCode('phone', $phone, $code, 'register')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '验证码错误或已过期',
            ])->setStatusCode(400);
        }
        
        // 检查手机号是否已注册
        $exists = $this->userModel->findByPhone($phone);
        if ($exists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '该手机号已被注册',
            ])->setStatusCode(400);
        }
        
        try {
            // 创建用户
            $user = $this->userModel->createUserByVerificationCode([
                'phone' => $phone,
            ]);
            
            $this->userModel->save($user);
            $user = $this->userModel->findById($this->userModel->getInsertID());
            
            // 添加到默认组
            $this->userModel->addToDefaultGroup($user);
            
            // 激活用户
            $user->activate();
            $this->userModel->save($user);
            
            // 自动登录
            $authenticator = auth('session')->getAuthenticator();
            $authenticator->startLogin($user);
            $authenticator->completeLogin($user);
            
            // 记录登录日志
            $this->loginLogModel->insert([
                'user_id' => $user->id,
                'app_id' => null,
                'login_ip' => $this->request->getIPAddress(),
                'login_time' => date('Y-m-d H:i:s'),
                'remember_me' => 0,
            ]);
            
            // 生成JWT Token用于共享Cookie（同域网站同步登录）
            $jwtManager = service('jwtmanager');
            $ttl = 3600; // 1小时
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 设置共享Cookie（同域网站可以通过此Cookie同步登录）
            // 注意：必须在setJSON之前设置Cookie，确保Cookie被包含在响应中
            $response = $this->setSsoLoginCookie($jwtToken, $ttl);
            
            // 返回JSON响应（session cookie 已经在 startLogin 中通过 session()->regenerate() 设置）
            // 使用已设置Cookie的Response对象返回JSON
            return $response->setJSON([
                'success' => true,
                'message' => '注册成功',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'phone' => $user->phone,
                        'temp_username' => $user->temp_username,
                    ],
                    'token' => $jwtToken,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '注册失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
    
    /**
     * 邮箱注册
     * POST /auth/register-by-email
     */
    public function registerByEmail(): ResponseInterface
    {
        $email = $this->request->getPost('email');
        $code = $this->request->getPost('code');
        
        if (!$email || !$code) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '邮箱和验证码不能为空',
            ])->setStatusCode(400);
        }
        
        // 验证验证码
        if (!$this->codeService->verifyCode('email', $email, $code, 'register')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '验证码错误或已过期',
            ])->setStatusCode(400);
        }
        
        // 检查邮箱是否已注册
        $exists = $this->userModel->findByEmail($email);
        if ($exists) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '该邮箱已被注册',
            ])->setStatusCode(400);
        }
        
        try {
            // 创建用户
            $user = $this->userModel->createUserByVerificationCode([
                'email' => $email,
            ]);
            
            $this->userModel->save($user);
            $user = $this->userModel->findById($this->userModel->getInsertID());
            
            // 添加到默认组
            $this->userModel->addToDefaultGroup($user);
            
            // 激活用户
            $user->activate();
            $this->userModel->save($user);
            
            // 自动登录
            $authenticator = auth('session')->getAuthenticator();
            $authenticator->startLogin($user);
            $authenticator->completeLogin($user);
            
            // 记录登录日志
            $this->loginLogModel->insert([
                'user_id' => $user->id,
                'app_id' => null,
                'login_ip' => $this->request->getIPAddress(),
                'login_time' => date('Y-m-d H:i:s'),
                'remember_me' => 0,
            ]);
            
            // 生成JWT Token用于共享Cookie（同域网站同步登录）
            $jwtManager = service('jwtmanager');
            $ttl = 3600; // 1小时
            $jwtToken = $jwtManager->generateToken($user, [
                'username' => $user->username,
            ], $ttl);
            
            // 设置共享Cookie（同域网站可以通过此Cookie同步登录）
            // 注意：必须在setJSON之前设置Cookie，确保Cookie被包含在响应中
            $response = $this->setSsoLoginCookie($jwtToken, $ttl);
            
            // 返回JSON响应（session cookie 已经在 startLogin 中通过 session()->regenerate() 设置）
            // 使用已设置Cookie的Response对象返回JSON
            return $response->setJSON([
                'success' => true,
                'message' => '注册成功',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'email' => $user->email,
                        'temp_username' => $user->temp_username,
                    ],
                    'token' => $jwtToken,
                ],
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '注册失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
    
    /**
     * 设置SSO登录共享Cookie
     * @param string $jwtToken JWT Token
     * @param int $ttl 过期时间（秒）
     * @return ResponseInterface
     */
    protected function setSsoLoginCookie(string $jwtToken, int $ttl): ResponseInterface
    {
        helper('cookie');
        $cookieDomain = config('Cookie')->domain; // 如 .sso.my
        
        if ($cookieDomain) {
            $cookieConfig = config('Cookie');
            $cookiePrefix = $cookieConfig->prefix ?? '';
            $sameSite = $cookieConfig->samesite ?? 'Lax';
            $secure = $cookieConfig->secure ?? false;
            
            // 设置共享Cookie
            $this->response->setCookie(
                'sso_login_token',  // name
                $jwtToken,          // value
                time() + $ttl,      // expire (timestamp)
                $cookieDomain,      // domain
                '/',                // path
                $cookiePrefix,      // prefix
                $secure,            // secure
                false,              // httpOnly (设置为false，允许JavaScript读取)
                $sameSite           // sameSite
            );
        }
        
        return $this->response;
    }
}
