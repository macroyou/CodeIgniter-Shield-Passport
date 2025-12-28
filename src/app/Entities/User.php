<?php

declare(strict_types=1);

namespace App\Entities;

use CodeIgniter\Shield\Entities\User as ShieldUser;
use CodeIgniter\Shield\Entities\UserIdentity;
use CodeIgniter\Shield\Authentication\Authenticators\Session;

/**
 * Custom User Entity
 * 自定义用户实体，扩展Shield的User实体
 * 修复在注册验证阶段访问email时的问题
 * 添加手机号和邮箱相关属性
 */
class User extends ShieldUser
{
    /**
     * 手机号
     */
    public ?string $phone = null;
    
    /**
     * 邮箱
     */
    public ?string $email = null;
    
    /**
     * 手机号是否已验证
     */
    public bool $phone_verified = false;
    
    /**
     * 邮箱是否已验证
     */
    public bool $email_verified = false;
    
    /**
     * 是否为临时用户名
     */
    public bool $temp_username = false;
    
    /**
     * 类型转换配置
     */
    protected $casts = [
        'phone_verified' => 'int-bool',
        'email_verified' => 'int-bool',
        'temp_username' => 'int-bool',
    ];
    
    /**
     * Accessor method to grab the user's email address.
     * Will cache it in $this->email, since it has
     * to hit the database the first time to get it, most likely.
     * 
     * 重写getEmail方法，在用户没有ID时返回空字符串，避免触发身份查询
     * 返回空字符串而不是null，避免strtolower()报错
     */
    public function getEmail(): ?string
    {
        // 如果用户还没有ID（注册验证阶段），直接返回空字符串，避免触发身份查询
        // 返回空字符串而不是null，因为NothingPersonalValidator会调用strtolower()
        if ($this->id === null) {
            // 直接返回空字符串，不尝试访问email属性
            return '';
        }

        // 如果用户有ID，调用父类方法获取email
        try {
            $email = parent::getEmail();
            return $email ?? '';
        } catch (\Exception $e) {
            // 如果获取失败，返回空字符串
            return '';
        }
    }

    /**
     * Returns the user's Email/Password identity.
     * 重写getEmailIdentity方法，在用户没有ID时返回null
     */
    public function getEmailIdentity(): ?UserIdentity
    {
        // 如果用户还没有ID（注册验证阶段），直接返回null
        if ($this->id === null) {
            return null;
        }

        return parent::getEmailIdentity();
    }

    /**
     * Accessor method for this user's UserIdentity objects.
     * Will populate if they don't exist.
     *
     * @param string $type 'all' returns all identities.
     *
     * @return list<UserIdentity>
     * 
     * 重写getIdentities方法，在用户没有ID时返回空数组
     */
    public function getIdentities(string $type = 'all'): array
    {
        // 如果用户还没有ID（注册验证阶段），直接返回空数组
        if ($this->id === null) {
            return [];
        }

        return parent::getIdentities($type);
    }

    /**
     * 获取已验证的手机号或邮箱
     * @return string|null
     */
    public function getVerifiedIdentifier(): ?string
    {
        if ($this->phone_verified && $this->phone) {
            return $this->phone;
        }
        
        if ($this->email_verified && $this->email) {
            return $this->email;
        }
        
        return null;
    }

    /**
     * 检查是否设置了密码
     * @return bool
     */
    public function hasPassword(): bool
    {
        $identities = $this->getIdentities();
        
        $sessionIdType = \CodeIgniter\Shield\Authentication\Authenticators\Session::ID_TYPE_USERNAME;
        $emailIdType = \CodeIgniter\Shield\Authentication\Authenticators\Session::ID_TYPE_EMAIL_PASSWORD;
        
        foreach ($identities as $identity) {
            // 检查是否有用户名密码或邮箱密码身份
            if ($identity->type === $sessionIdType || $identity->type === $emailIdType) {
                return true;
            }
        }
        
        return false;
    }
}

