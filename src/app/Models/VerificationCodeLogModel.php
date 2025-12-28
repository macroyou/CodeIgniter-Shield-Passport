<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Verification Code Log Model
 * 验证码发送记录模型
 */
class VerificationCodeLogModel extends Model
{
    protected $table = 'verification_code_logs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'type',
        'target',
        'purpose',
        'code_id',
        'status',
        'error_message',
        'ip_address',
    ];
    
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    
    protected $validationRules = [
        'type' => 'required|in_list[phone,email]',
        'target' => 'required|max_length[255]',
        'purpose' => 'required|in_list[register,login,reset_password]',
        'status' => 'required|in_list[success,failed]',
    ];
}

