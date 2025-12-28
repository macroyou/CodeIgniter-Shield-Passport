<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * User Activity Model
 * 用户活动记录模型
 */
class UserActivityModel extends Model
{
    protected $table            = 'user_activities';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'user_id',
        'app_id',
        'activity_time',
        'activity_type',
        'ip_address',
    ];

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';

    // Validation
    protected $validationRules = [
        'user_id'      => 'required|integer',
        'app_id'       => 'required|integer',
        'activity_time' => 'required|valid_date',
        'activity_type' => 'permit_empty|max_length[50]',
        'ip_address'   => 'permit_empty|max_length[45]',
    ];
    protected $validationMessages = [];
    protected $skipValidation     = false;
    protected $cleanValidationRules = true;

    /**
     * 记录用户活动
     * 
     * @param int $userId 用户ID
     * @param int $appId 应用ID
     * @param string $activityType 活动类型
     * @param string|null $ipAddress IP地址
     * @return bool 是否成功
     */
    public function recordActivity(int $userId, int $appId, string $activityType = 'heartbeat', ?string $ipAddress = null): bool
    {
        $result = $this->insert([
            'user_id'       => $userId,
            'app_id'        => $appId,
            'activity_time' => date('Y-m-d H:i:s'),
            'activity_type' => $activityType,
            'ip_address'    => $ipAddress ?? service('request')->getIPAddress(),
        ]);
        
        // insert()方法成功时返回插入的ID（int），失败时返回false
        // 需要转换为布尔值
        return $result !== false;
    }
}

