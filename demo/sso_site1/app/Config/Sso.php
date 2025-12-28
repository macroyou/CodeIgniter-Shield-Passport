<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * SSO配置
 * 用于区分同域网站和跨域网站的登录逻辑
 */
class Sso extends BaseConfig
{
    /**
     * 登录类型
     * 1 = 同域网站（同步登录，通过共享Cookie）
     * 2 = 跨域网站（快捷登录，通过redirect_url传递Token）
     * 
     * @var int
     */
    public int $loginType = 2; // sso_site1是跨域网站
    
    /**
     * 用户中心API地址
     * 从环境变量读取，如果没有则使用默认值
     * 
     * @var string
     */
    public string $userCenterApiUrl = '';
    
    /**
     * 业务网站登录回调地址（用于快捷登录）
     * 
     * @var string
     */
    public string $callbackUrl = '/auth/loginback';
    
    public function __construct()
    {
        parent::__construct();
        
        // 从环境变量读取用户中心API地址
        $this->userCenterApiUrl = getenv('USER_CENTER_API_URL') ?: 'http://usercenter.sso.my';
    }
}

