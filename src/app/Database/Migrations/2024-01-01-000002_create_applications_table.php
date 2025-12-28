<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Create Applications Table
 * 应用管理表，用于管理业务网站的授权
 */
class CreateApplicationsTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'          => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'app_name'    => ['type' => 'varchar', 'constraint' => 100, 'comment' => '应用名称'],
            'app_id'      => ['type' => 'varchar', 'constraint' => 50, 'comment' => '应用标识'],
            'app_secret'  => ['type' => 'varchar', 'constraint' => 255, 'comment' => '授权码（加密存储）'],
            'callback_url' => ['type' => 'varchar', 'constraint' => 255, 'null' => true, 'comment' => '回调地址'],
            'status'      => ['type' => 'tinyint', 'constraint' => 1, 'default' => 1, 'comment' => '应用状态：1-启用，0-禁用'],
            'created_at'  => ['type' => 'datetime', 'null' => true],
            'updated_at'  => ['type' => 'datetime', 'null' => true],
            'created_by'  => ['type' => 'int', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'comment' => '创建人ID'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('app_id');
        $this->forge->addKey('status');
        $this->forge->createTable('applications', true);
    }

    public function down(): void
    {
        $this->forge->dropTable('applications', true);
    }
}

