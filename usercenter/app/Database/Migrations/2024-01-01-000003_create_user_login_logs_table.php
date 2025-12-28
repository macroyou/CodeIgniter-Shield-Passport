<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create User Login Logs Table
 * 用户登录记录表，记录用户的登录信息
 */
class CreateUserLoginLogsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'comment' => '用户ID'],
            'app_id'      => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'comment' => '应用ID，记录从哪个应用登录'],
            'login_ip'    => ['type' => 'varchar', 'constraint' => 45, 'comment' => '登录IP地址'],
            'login_time'  => ['type' => 'datetime', 'comment' => '登录时间'],
            'logout_time' => ['type' => 'datetime', 'null' => true, 'comment' => '退出时间'],
            'remember_me' => ['type' => 'tinyint', 'constraint' => 1, 'default' => 0, 'comment' => '是否记住登录状态：1-是，0-否'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('app_id');
        $this->forge->addKey('login_time');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('app_id', 'applications', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('user_login_logs', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_login_logs', true);
    }
}

