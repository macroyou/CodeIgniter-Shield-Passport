<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

/**
 * Application Model
 * 应用管理模型
 */
class ApplicationModel extends Model
{
    protected $table            = 'applications';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'app_name',
        'app_id',
        'app_secret',
        'callback_url',
        'status',
        'login_type',
        'created_by',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'app_name'    => 'required|max_length[100]',
        'app_id'      => 'required|max_length[50]|is_unique[applications.app_id,id,{id}]',
        'app_secret'  => 'required|max_length[255]',
        'callback_url' => 'permit_empty|valid_url',
        'status'      => 'permit_empty|in_list[0,1]',
    ];
    protected $validationMessages = [];
    protected $skipValidation     = false;
    protected $cleanValidationRules = true;

    // Callbacks
    protected $allowCallbacks = true;
    protected $beforeInsert   = ['encryptAppSecret'];
    protected $beforeUpdate   = ['encryptAppSecret'];
    protected $afterFind      = ['decryptAppSecret'];

    /**
     * 加密应用密钥
     */
    protected function encryptAppSecret(array $data): array
    {
        if (isset($data['data']['app_secret']) && !empty($data['data']['app_secret'])) {
            $encrypter = \Config\Services::encrypter();
            $data['data']['app_secret'] = base64_encode($encrypter->encrypt($data['data']['app_secret']));
        }
        return $data;
    }

    /**
     * 解密应用密钥
     */
    protected function decryptAppSecret(array $data): array
    {
        if (isset($data['data']['app_secret']) && !empty($data['data']['app_secret'])) {
            $encrypter = \Config\Services::encrypter();
            try {
                $data['data']['app_secret'] = $encrypter->decrypt(base64_decode($data['data']['app_secret']));
            } catch (\Exception $e) {
                // 如果解密失败，可能是旧数据，保持原样
            }
        }
        return $data;
    }

    /**
     * 根据app_id和app_secret验证应用
     */
    public function verifyApplication(string $appId, string $appSecret): ?array
    {
        $app = $this->where('app_id', $appId)
            ->where('status', 1)
            ->first();

        if (!$app) {
            log_message('debug', 'ApplicationModel::verifyApplication：应用不存在或未启用，app_id=' . $appId);
            return null;
        }

        // 记录调试信息（不记录完整密钥）
        log_message('debug', 'ApplicationModel::verifyApplication：开始验证，app_id=' . $appId);
        log_message('debug', 'ApplicationModel::verifyApplication：请求的app_secret长度=' . strlen($appSecret));
        log_message('debug', 'ApplicationModel::verifyApplication：数据库中的app_secret长度=' . strlen($app['app_secret'] ?? ''));
        
        // 直接对比（因为 $app['app_secret'] 已经是解密后的值）
        // 因为CodeIgniter 4 模型的「字段访问器（Accessor）」已经自动解密，无需再手动解密
        if ($app['app_secret'] === $appSecret) {
            log_message('debug', 'ApplicationModel::verifyApplication：密钥验证成功');
            return $app;
        }

        // 如果直接对比失败，尝试手动解密对比（兼容旧数据或解密失败的情况）
        $encrypter = \Config\Services::encrypter();
        
        try {
            // 尝试解密数据库中的密钥（可能是加密存储的）
            $decryptedSecret = $encrypter->decrypt(base64_decode($app['app_secret']));
            
            if ($decryptedSecret === $appSecret) {
                log_message('debug', 'ApplicationModel::verifyApplication：密钥验证成功（手动解密）');
                return $app;
            }
        } catch (\Exception $e) {
            log_message('debug', 'ApplicationModel::verifyApplication：手动解密失败，' . $e->getMessage());
        }

        log_message('debug', 'ApplicationModel::verifyApplication：密钥验证失败');
        return null;
    }

    /**
     * 生成应用密钥
     */
    public function generateAppSecret(): string
    {
        return bin2hex(random_bytes(32)); // 64字符的随机字符串
    }
}

