<?php

declare(strict_types=1);

namespace App\Services;

use Config\Sms as SmsConfig;

/**
 * SMS Service
 * 短信服务
 * 支持多种服务提供商（适配器模式）
 */
class SmsService
{
    protected SmsConfig $config;
    
    public function __construct()
    {
        $this->config = config('Sms');
    }
    
    /**
     * 发送验证码
     * @param string $phone 手机号
     * @param string $code 验证码
     * @return bool
     */
    public function sendVerificationCode(string $phone, string $code): bool
    {
        switch ($this->config->provider) {
            case 'aliyun':
                return $this->sendViaAliyun($phone, $code);
            case 'tencent':
                return $this->sendViaTencent($phone, $code);
            case 'local':
                return $this->sendViaLocal($phone, $code);
            case 'mock':
            default:
                return $this->sendViaMock($phone, $code);
        }
    }
    
    /**
     * 模拟发送（开发环境）
     * @param string $phone 手机号
     * @param string $code 验证码
     * @return bool
     */
    protected function sendViaMock(string $phone, string $code): bool
    {
        log_message('info', "短信验证码 [模拟] 手机号: {$phone}, 验证码: {$code}");
        return true;
    }
    
    /**
     * 阿里云发送
     * @param string $phone 手机号
     * @param string $code 验证码
     * @return bool
     */
    protected function sendViaAliyun(string $phone, string $code): bool
    {
        // TODO: 实现阿里云短信发送
        // 暂时使用模拟发送
        return $this->sendViaMock($phone, $code);
    }
    
    /**
     * 腾讯云发送
     * @param string $phone 手机号
     * @param string $code 验证码
     * @return bool
     */
    protected function sendViaTencent(string $phone, string $code): bool
    {
        // TODO: 实现腾讯云短信发送
        // 暂时使用模拟发送
        return $this->sendViaMock($phone, $code);
    }
    
    /**
     * 本地网关发送
     * @param string $phone 手机号
     * @param string $code 验证码
     * @return bool
     */
    protected function sendViaLocal(string $phone, string $code): bool
    {
        // TODO: 实现本地短信网关发送
        // 暂时使用模拟发送
        return $this->sendViaMock($phone, $code);
    }
}

