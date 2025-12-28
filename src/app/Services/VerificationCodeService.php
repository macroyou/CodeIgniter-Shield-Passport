<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\VerificationCodeModel;
use App\Models\VerificationCodeLogModel;
use Config\VerificationCode as VerificationCodeConfig;

/**
 * Verification Code Service
 * 验证码服务
 */
class VerificationCodeService
{
    protected VerificationCodeModel $codeModel;
    protected VerificationCodeLogModel $logModel;
    protected SmsService $smsService;
    protected EmailService $emailService;
    protected VerificationCodeConfig $config;
    
    public function __construct()
    {
        $this->codeModel = new VerificationCodeModel();
        $this->logModel = new VerificationCodeLogModel();
        $this->smsService = new SmsService();
        $this->emailService = new EmailService();
        $this->config = config('VerificationCode');
    }
    
    /**
     * 生成验证码
     * @param string $type 类型：phone/email
     * @param string $target 目标：手机号或邮箱
     * @param string $purpose 用途：register/login/reset_password
     * @return array ['code_id' => int, 'code' => string, 'expires_in' => int]
     * @throws \RuntimeException
     */
    public function generateCode(string $type, string $target, string $purpose): array
    {
        // 检查发送频率
        if (!$this->canSendCode($type, $target)) {
            throw new \RuntimeException('发送频率过高，请稍后再试');
        }
        
        // 生成验证码
        $code = $this->generateRandomCode();
        
        // 计算过期时间
        $expiresAt = date('Y-m-d H:i:s', time() + $this->config->expiresIn);
        
        // 保存验证码
        $codeId = $this->codeModel->insert([
            'type' => $type,
            'target' => $target,
            'code' => $code,
            'purpose' => $purpose,
            'expires_at' => $expiresAt,
            'used' => 0,
            'attempt_count' => 0,
        ]);
        
        if (!$codeId) {
            throw new \RuntimeException('保存验证码失败');
        }
        
        // 发送验证码
        $sent = false;
        try {
            if ($type === 'phone') {
                $sent = $this->smsService->sendVerificationCode($target, $code);
            } elseif ($type === 'email') {
                $sent = $this->emailService->sendVerificationCode($target, $code);
            }
            
            // 记录发送日志
            $this->logModel->insert([
                'type' => $type,
                'target' => $target,
                'purpose' => $purpose,
                'code_id' => $codeId,
                'status' => $sent ? 'success' : 'failed',
                'ip_address' => service('request')->getIPAddress(),
            ]);
        } catch (\Exception $e) {
            // 记录错误
            $this->logModel->insert([
                'type' => $type,
                'target' => $target,
                'purpose' => $purpose,
                'code_id' => $codeId,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'ip_address' => service('request')->getIPAddress(),
            ]);
            
            throw $e;
        }
        
        return [
            'code_id' => $codeId,
            'code' => $code, // 开发环境返回，生产环境不返回
            'expires_in' => $this->config->expiresIn,
        ];
    }
    
    /**
     * 验证验证码
     * @param string $type 类型：phone/email
     * @param string $target 目标：手机号或邮箱
     * @param string $code 验证码
     * @param string $purpose 用途：register/login/reset_password
     * @return bool
     */
    public function verifyCode(string $type, string $target, string $code, string $purpose): bool
    {
        // 查找有效的验证码
        $codeRecord = $this->codeModel->findValidCode($type, $target, $code, $purpose);
        
        if (!$codeRecord) {
            // 增加尝试次数（如果验证码存在但无效）
            $existingCode = $this->codeModel->where('type', $type)
                ->where('target', $target)
                ->where('code', $code)
                ->where('purpose', $purpose)
                ->where('used', 0)
                ->first();
            
            if ($existingCode) {
                $this->codeModel->incrementAttempts((int) $existingCode['id']);
            }
            
            return false;
        }
        
        // 验证成功，标记为已使用
        $this->codeModel->markAsUsed((int) $codeRecord['id']);
        
        return true;
    }
    
    /**
     * 检查是否可以发送验证码（频率限制）
     * @param string $type 类型：phone/email
     * @param string $target 目标：手机号或邮箱
     * @return bool true=可以发送，false=频率限制
     */
    public function canSendCode(string $type, string $target): bool
    {
        // 查找最近的发送记录
        $recentLog = $this->logModel->where('type', $type)
            ->where('target', $target)
            ->where('status', 'success')
            ->where('created_at >', date('Y-m-d H:i:s', time() - $this->config->sendInterval))
            ->first();
        
        return $recentLog === null;
    }
    
    /**
     * 生成随机验证码
     * @return string
     */
    protected function generateRandomCode(): string
    {
        $code = '';
        $charset = $this->config->charset;
        $length = $this->config->codeLength;
        
        for ($i = 0; $i < $length; $i++) {
            $code .= $charset[mt_rand(0, strlen($charset) - 1)];
        }
        
        return $code;
    }
}

