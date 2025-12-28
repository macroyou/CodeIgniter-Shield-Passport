<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * User Login Log Model
 * 用户登录记录模型
 */
class UserLoginLogModel extends Model
{
    protected $table            = 'user_login_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'app_id',
        'login_ip',
        'login_time',
        'logout_time',
        'remember_me',
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';

    // Validation
    protected $validationRules = [
        'user_id'    => 'required|integer',
        'app_id'     => 'permit_empty|integer',
        'login_ip'   => 'required|max_length[45]',
        'login_time' => 'required|valid_date',
        'remember_me' => 'permit_empty|in_list[0,1]',
    ];
    protected $validationMessages = [];
    protected $skipValidation     = false;
    protected $cleanValidationRules = true;
}

