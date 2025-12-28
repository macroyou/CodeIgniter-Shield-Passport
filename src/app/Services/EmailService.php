<?php

declare(strict_types=1);

namespace App\Services;

use Config\Email as EmailConfig;
use CodeIgniter\Email\Email;

/**
 * Email Service
 * 邮件服务
 */
class EmailService
{
    protected EmailConfig $config;
    protected Email $email;
    
    public function __construct()
    {
        $this->config = config('Email');
        $this->email = \Config\Services::email();
    }
    
    /**
     * 发送验证码
     * @param string $email 邮箱
     * @param string $code 验证码
     * @return bool
     */
    public function sendVerificationCode(string $email, string $code): bool
    {
        $this->email->setFrom($this->config->fromEmail, $this->config->fromName);
        $this->email->setTo($email);
        $this->email->setSubject('验证码');
        $this->email->setMessage("您的验证码是：{$code}，有效期10分钟。");
        
        // 开发环境使用模拟发送
        if (ENVIRONMENT === 'development') {
            log_message('info', "邮件验证码 [模拟] 邮箱: {$email}, 验证码: {$code}");
            return true;
        }
        
        return $this->email->send();
    }
}

