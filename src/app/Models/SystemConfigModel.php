<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * System Config Model
 * 系统配置模型
 */
class SystemConfigModel extends Model
{
    protected $table            = 'system_config';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'config_key',
        'config_value',
        'config_desc',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'config_key'   => 'required|max_length[100]',
        'config_value' => 'permit_empty',
        'config_desc'  => 'permit_empty|max_length[255]',
    ];
    protected $validationMessages = [];
    protected $skipValidation     = false;
    protected $cleanValidationRules = true;

    /**
     * 获取配置值
     */
    public function getConfig(string $key, $default = null)
    {
        $config = $this->where('config_key', $key)->first();
        return $config ? $config['config_value'] : $default;
    }

    /**
     * 设置配置值
     */
    public function setConfig(string $key, $value, ?string $desc = null): bool
    {
        $config = $this->where('config_key', $key)->first();
        if ($config) {
            return $this->update($config['id'], [
                'config_value' => $value,
                'config_desc'  => $desc ?? $config['config_desc'],
            ]);
        } else {
            return $this->insert([
                'config_key'   => $key,
                'config_value' => $value,
                'config_desc'  => $desc,
            ]);
        }
    }

    /**
     * 获取默认退出时间（秒）
     */
    public function getDefaultLogoutTime(): int
    {
        return (int) $this->getConfig('default_logout_time', 1800); // 默认30分钟
    }

    /**
     * 获取心跳间隔时间（秒）
     */
    public function getHeartbeatInterval(): int
    {
        return (int) $this->getConfig('heartbeat_interval', 300); // 默认5分钟
    }
}

