<?php
/**
 * Fanqusite 番趣(R)
 * A website application framework system for enterprises and individuals.
 * This is not a freeware, use is subject to license terms.
 * 
 * @copyright Copyright (c) 2002 - 2021 Macroyou, Inc.
 * @copyright 版权所有 (c) 2014 - 2099 桂林漫游网络科技有限公司 (https://macroyou.com)
 * 
 * Author: 3H
 * Date: 2025-12-18 13:27:10
 * LastEditors: 3H
 * LastEditTime: 2025-12-19 16:30:53
 * Link: https://fanqu.com
 * FilePath: /usercenter/app/Config/AuthJWT.php
 * Description: Macroyou company's software source file.
 */

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthJWT as ShieldAuthJWT;

/**
 * JWT Authenticator Configuration
 */
class AuthJWT extends ShieldAuthJWT
{
    /**
     * --------------------------------------------------------------------
     * Name of Authenticator Header
     * --------------------------------------------------------------------
     * The name of Header that the Authorization token should be found.
     */
    public string $authenticatorHeader = 'Authorization';

    /**
     * --------------------------------------------------------------------
     * The Default Payload Items
     * --------------------------------------------------------------------
     * All JWTs will have these claims in the payload.
     *
     * @var array<string, string>
     */
    public array $defaultClaims = [
        'iss' => 'usercenter',
    ];

    /**
     * --------------------------------------------------------------------
     * The Keys
     * --------------------------------------------------------------------
     * The key of the array is the key group name.
     * The first key of the group is used for signing.
     *
     * @var array<string, array<int, array<string, string>>>
     */
    public array $keys;

    /**
     * --------------------------------------------------------------------
     * Time To Live (in seconds)
     * --------------------------------------------------------------------
     * Specifies the amount of time, in seconds, that a token is valid.
     * 默认1小时，记住登录状态时会更长
     */
    public int $timeToLive = HOUR;

    /**
     * --------------------------------------------------------------------
     * Record Login Attempts
     * --------------------------------------------------------------------
     * Whether login attempts are recorded in the database.
     */
    public int $recordLoginAttempt = \Config\Auth::RECORD_LOGIN_ATTEMPT_FAILURE;

    public function __construct()
    {
        $this->keys = [
            'default' => [
                [
                    'kid' => '',
                    'alg' => 'HS256',
                    // 需要设置一个至少256位的随机字符串作为密钥
                    // 可以通过命令生成: php -r 'echo base64_encode(random_bytes(32));'
                    'secret' => getenv('authjwt.keys.default.0.secret') ?: '8XBFsF6HThIa7OV/bSynahEch+WbKrGcuiJVYPiwqPE=',
                ],
            ],
        ];

        return parent::__construct();
    }
}

