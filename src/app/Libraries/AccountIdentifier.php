<?php

declare(strict_types=1);

namespace App\Libraries;

/**
 * Account Identifier
 * 账号识别工具类
 * 自动识别账号类型（手机号、邮箱或用户名）
 */
class AccountIdentifier
{
    /**
     * 识别账号类型
     * @param string $account 账号（手机号、邮箱或用户名）
     * @return array ['type' => 'phone'|'email'|'username', 'value' => string]
     */
    public static function identify(string $account): array
    {
        $account = trim($account);
        
        // 1. 检查是否为手机号（11位数字，1开头）
        if (preg_match('/^1[3-9]\d{9}$/', $account)) {
            return [
                'type' => 'phone',
                'value' => $account,
            ];
        }
        
        // 2. 检查是否为邮箱（包含@符号）
        if (filter_var($account, FILTER_VALIDATE_EMAIL)) {
            return [
                'type' => 'email',
                'value' => $account,
            ];
        }
        
        // 3. 其他情况视为用户名
        return [
            'type' => 'username',
            'value' => $account,
        ];
    }
}

