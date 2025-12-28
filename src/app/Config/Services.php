<?php

namespace Config;

use CodeIgniter\Config\BaseService;
use CodeIgniter\Shield\Config\Services as ShieldServices;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    /**
     * The base auth class
     * 注册Shield的auth服务
     */
    public static function auth(bool $getShared = true)
    {
        return ShieldServices::auth($getShared);
    }

    /**
     * Password utilities.
     * 注册Shield的passwords服务
     */
    public static function passwords(bool $getShared = true)
    {
        return ShieldServices::passwords($getShared);
    }

    /**
     * JWT Manager.
     * 注册Shield的jwtmanager服务
     */
    public static function jwtmanager(bool $getShared = true)
    {
        return ShieldServices::jwtmanager($getShared);
    }
}
