<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * SMS Configuration
 * 短信配置
 */
class Sms extends BaseConfig
{
    /**
     * 短信服务提供商
     * aliyun/tencent/local/mock
     */
    public string $provider = 'mock';
    
    /**
     * 阿里云配置
     */
    public array $aliyun = [
        'access_key_id' => '',
        'access_key_secret' => '',
        'sign_name' => '',
        'template_code' => '',
    ];
    
    /**
     * 腾讯云配置
     */
    public array $tencent = [
        'secret_id' => '',
        'secret_key' => '',
        'sdk_app_id' => '',
        'sign_name' => '',
        'template_id' => '',
    ];
}

