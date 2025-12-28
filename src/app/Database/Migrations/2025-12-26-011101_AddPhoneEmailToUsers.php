<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use CodeIgniter\Shield\Config\Auth;

/**
 * Add Phone and Email Fields to Users Table
 * 为users表添加手机号和邮箱字段
 */
class AddPhoneEmailToUsers extends Migration
{
    /**
     * Auth Table names
     */
    private array $tables;

    public function __construct()
    {
        /** @var Auth $authConfig */
        $authConfig = config('Auth');

        if ($authConfig->DBGroup !== null) {
            $this->DBGroup = $authConfig->DBGroup;
        }

        parent::__construct();

        $this->tables = $authConfig->tables;
    }

    public function up(): void
    {
        // 添加新字段到users表
        $fields = [
            'phone' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => true,
                'comment' => '手机号',
                'after' => 'username',
            ],
            'email' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
                'comment' => '邮箱',
                'after' => 'phone',
            ],
            'phone_verified' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '手机号是否已验证',
                'after' => 'email',
            ],
            'email_verified' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '邮箱是否已验证',
                'after' => 'phone_verified',
            ],
            'temp_username' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '是否为临时用户名（0=否，1=是）',
                'after' => 'email_verified',
            ],
        ];
        
        $this->forge->addColumn($this->tables['users'], $fields);
        
        // 添加唯一索引（MySQL不支持WHERE条件，使用普通唯一索引，但允许NULL）
        // 注意：MySQL的唯一索引允许多个NULL值
        $this->db->query('CREATE UNIQUE INDEX idx_phone ON ' . $this->tables['users'] . '(phone)');
        $this->db->query('CREATE UNIQUE INDEX idx_email ON ' . $this->tables['users'] . '(email)');
    }

    public function down(): void
    {
        // 删除索引
        $this->forge->dropKey($this->tables['users'], 'idx_phone');
        $this->forge->dropKey($this->tables['users'], 'idx_email');
        
        // 删除字段
        $fields = ['phone', 'email', 'phone_verified', 'email_verified', 'temp_username'];
        $this->forge->dropColumn($this->tables['users'], $fields);
    }
}
