<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create Verification Code Logs Table
 * 创建验证码发送记录表
 */
class CreateVerificationCodeLogsTable extends Migration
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
                'comment' => '类型：phone/email',
            ],
            'target' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'comment' => '目标：手机号或邮箱',
            ],
            'purpose' => [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'comment' => '用途：register/login/reset_password',
            ],
            'code_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
                'comment' => '关联的验证码ID',
            ],
            'status' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'comment' => '状态：success/failed',
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
                'comment' => '错误信息',
            ],
            'ip_address' => [
                'type' => 'VARCHAR',
                'constraint' => 45,
                'null' => true,
                'comment' => 'IP地址',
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
        $this->forge->addKey('created_at');
        
        $this->forge->createTable('verification_code_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('verification_code_logs', true);
    }
}

