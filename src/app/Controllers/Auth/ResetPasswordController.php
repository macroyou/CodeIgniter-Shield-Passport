<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use App\Services\VerificationCodeService;
use App\Models\UserModel;
use CodeIgniter\Shield\Authentication\Passwords;
use CodeIgniter\Shield\Traits\Viewable;

/**
 * Reset Password Controller
 * 找回密码控制器
 */
class ResetPasswordController extends BaseController
{
    use Viewable;
    
    protected VerificationCodeService $codeService;
    protected UserModel $userModel;
    
    public function __construct()
    {
        $this->codeService = new VerificationCodeService();
        $this->userModel = model(UserModel::class);
    }
    
    /**
     * 显示找回密码页面
     * GET /auth/reset-password
     */
    public function resetPasswordView(): string
    {
        return $this->view('auth/reset_password');
    }
    
    /**
     * 发送找回密码验证码
     * POST /auth/send-reset-code
     */
    public function sendResetCode(): ResponseInterface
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
        
        // 检查账号是否已注册
        if ($type === 'phone') {
            $user = $this->userModel->findByPhone($target);
        } else {
            $user = $this->userModel->findByEmail($target);
        }
        
        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '该' . ($type === 'phone' ? '手机号' : '邮箱') . '未注册',
            ])->setStatusCode(400);
        }
        
        try {
            $result = $this->codeService->generateCode($type, $target, 'reset_password');
            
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
     * 验证验证码并重置密码
     * POST /auth/reset-password
     */
    public function resetPassword(): ResponseInterface
    {
        $type = $this->request->getPost('type'); // phone 或 email
        $phone = $this->request->getPost('phone');
        $email = $this->request->getPost('email');
        $code = $this->request->getPost('code');
        $password = $this->request->getPost('password');
        $passwordConfirm = $this->request->getPost('password_confirm');
        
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
        
        if (!$code || !$password || !$passwordConfirm) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '验证码、密码和确认密码不能为空',
            ])->setStatusCode(400);
        }
        
        if ($password !== $passwordConfirm) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '两次输入的密码不一致',
            ])->setStatusCode(400);
        }
        
        // 验证密码强度
        $validation = \Config\Services::validation();
        $validation->setRules([
            'password' => 'required|min_length[8]',
        ]);
        
        if (!$validation->run(['password' => $password])) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '密码长度至少8位',
            ])->setStatusCode(400);
        }
        
        $target = $type === 'phone' ? $phone : $email;
        
        // 验证验证码
        if (!$this->codeService->verifyCode($type, $target, $code, 'reset_password')) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '验证码错误或已过期',
            ])->setStatusCode(400);
        }
        
        // 查找用户
        $user = $type === 'phone' 
            ? $this->userModel->findByPhone($target)
            : $this->userModel->findByEmail($target);
        
        if (!$user) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '账号不存在',
            ])->setStatusCode(400);
        }
        
        try {
            // 更新密码
            $passwords = service('passwords');
            $passwordHash = $passwords->hash($password);
            
            // 更新用户密码身份
            $identityModel = model(\CodeIgniter\Shield\Models\UserIdentityModel::class);
            
            // 查找现有的密码身份（可能是用户名密码或邮箱密码）
            $sessionIdType = \CodeIgniter\Shield\Authentication\Authenticators\Session::ID_TYPE_USERNAME;
            $emailIdType = \CodeIgniter\Shield\Authentication\Authenticators\Session::ID_TYPE_EMAIL_PASSWORD;
            
            $identities = $identityModel->where('user_id', $user->id)
                ->whereIn('type', [$sessionIdType, $emailIdType])
                ->findAll();
            
            if (empty($identities)) {
                // 如果没有密码身份，创建一个新的用户名密码身份
                $identityModel->insert([
                    'user_id' => $user->id,
                    'type' => $sessionIdType,
                    'secret' => $user->username,
                    'secret2' => $passwordHash,
                ]);
            } else {
                // 更新现有的密码身份
                foreach ($identities as $identity) {
                    $identity->secret2 = $passwordHash;
                    $identityModel->save($identity);
                }
            }
            
            return $this->response->setJSON([
                'success' => true,
                'message' => '密码重置成功',
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON([
                'success' => false,
                'message' => '重置密码失败：' . $e->getMessage(),
            ])->setStatusCode(500);
        }
    }
}

