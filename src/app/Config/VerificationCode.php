<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Verification Code Configuration
 * 验证码配置
 */
class VerificationCode extends BaseConfig
{
    /**
     * 验证码长度
     */
    public int $codeLength = 6;
    
    /**
     * 验证码有效期（秒）
     */
    public int $expiresIn = 600; // 10分钟
    
    /**
     * 验证码尝试次数限制
     */
    public int $maxAttempts = 5;
    
    /**
     * 发送频率限制（秒）
     */
    public int $sendInterval = 60; // 60秒
    
    /**
     * 验证码字符集（数字）
     */
    public string $charset = '0123456789';
}

