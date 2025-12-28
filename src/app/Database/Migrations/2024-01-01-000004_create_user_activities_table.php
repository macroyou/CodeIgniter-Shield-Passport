<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create User Activities Table
 * 用户活动记录表，记录用户的活动信息（用于活动心跳同步）
 */
class CreateUserActivitiesTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'comment' => '用户ID'],
            'app_id'        => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'comment' => '应用ID'],
            'activity_time' => ['type' => 'datetime', 'comment' => '活动时间'],
            'activity_type' => ['type' => 'varchar', 'constraint' => 50, 'default' => 'heartbeat', 'comment' => '活动类型：login-登录，heartbeat-心跳，action-操作'],
            'ip_address'   => ['type' => 'varchar', 'constraint' => 45, 'null' => true, 'comment' => 'IP地址'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('app_id');
        $this->forge->addKey('activity_time');
        $this->forge->addKey(['user_id', 'activity_time']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('app_id', 'applications', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('user_activities', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_activities', true);
    }
}

