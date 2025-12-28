<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create Verification Codes Table
 * 创建验证码表
 */
class CreateVerificationCodesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'type' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'comment' => '验证码类型：phone/email',
            ],
            'target' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'comment' => '目标：手机号或邮箱',
            ],
            'code' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
                'comment' => '验证码',
            ],
            'purpose' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'comment' => '用途：register/login/reset_password',
            ],
            'expires_at' => [
                'type' => 'DATETIME',
                'comment' => '过期时间',
            ],
            'used' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
                'comment' => '是否已使用',
            ],
            'attempt_count' => [
                'type' => 'INT',
                'default' => 0,
                'comment' => '尝试次数',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['target', 'type']);
        $this->forge->addKey('code');
        $this->forge->addKey('expires_at');
        $this->forge->addKey('used');
        
        $this->forge->createTable('verification_codes', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('verification_codes', true);
    }
}

