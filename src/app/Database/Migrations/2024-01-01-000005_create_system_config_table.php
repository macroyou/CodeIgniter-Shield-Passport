<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create System Config Table
 * 系统配置表，用于存储系统配置信息（如默认退出时间等）
 */
class CreateSystemConfigTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'config_key' => ['type' => 'varchar', 'constraint' => 100, 'comment' => '配置键'],
            'config_value' => ['type' => 'text', 'null' => true, 'comment' => '配置值'],
            'config_desc' => ['type' => 'varchar', 'constraint' => 255, 'null' => true, 'comment' => '配置说明'],
            'created_at' => ['type' => 'datetime', 'null' => true],
            'updated_at' => ['type' => 'datetime', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('config_key');
        $this->forge->createTable('system_config', true);

        // 插入默认配置
        $defaultConfigs = [
            [
                'config_key'   => 'default_logout_time',
                'config_value' => '1800', // 30分钟（秒）
                'config_desc'  => '默认退出时间（秒），用户在此时间内没有任何操作则自动退出',
            ],
            [
                'config_key'   => 'heartbeat_interval',
                'config_value' => '300', // 5分钟（秒）
                'config_desc'  => '心跳间隔时间（秒），业务网站推荐的心跳发送间隔',
            ],
        ];

        $this->db->table('system_config')->insertBatch($defaultConfigs);
    }

    public function down(): void
    {
        $this->forge->dropTable('system_config', true);
    }
}

