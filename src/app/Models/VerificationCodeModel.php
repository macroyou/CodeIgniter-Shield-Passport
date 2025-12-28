<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Verification Code Model
 * 验证码模型
 */
class VerificationCodeModel extends Model
{
    protected $table = 'verification_codes';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = false;
    protected $protectFields = true;
    protected $allowedFields = [
        'type',
        'target',
        'code',
        'purpose',
        'expires_at',
        'used',
        'attempt_count',
    ];
    
    protected $useTimestamps = true;
    protected $dateFormat = 'datetime';
    
    protected $validationRules = [
        'type' => 'required|in_list[phone,email]',
        'target' => 'required|max_length[255]',
        'code' => 'required|max_length[10]',
        'purpose' => 'required|in_list[register,login,reset_password]',
        'expires_at' => 'required|valid_date',
    ];
    
    /**
     * 查找有效的验证码
     * @param string $type 类型：phone/email
     * @param string $target 目标：手机号或邮箱
     * @param string $code 验证码
     * @param string $purpose 用途：register/login/reset_password
     * @return array|null
     */
    public function findValidCode(string $type, string $target, string $code, string $purpose): ?array
    {
        return $this->where('type', $type)
            ->where('target', $target)
            ->where('code', $code)
            ->where('purpose', $purpose)
            ->where('used', 0)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->where('attempt_count <', 5)
            ->first();
    }
    
    /**
     * 标记验证码为已使用
     * @param int $id 验证码ID
     * @return bool
     */
    public function markAsUsed(int $id): bool
    {
        return $this->update($id, [
            'used' => 1,
        ]);
    }
    
    /**
     * 增加尝试次数
     * @param int $id 验证码ID
     * @return bool
     */
    public function incrementAttempts(int $id): bool
    {
        $code = $this->find($id);
        if (!$code) {
            return false;
        }
        
        return $this->update($id, [
            'attempt_count' => $code['attempt_count'] + 1,
        ]);
    }
}

