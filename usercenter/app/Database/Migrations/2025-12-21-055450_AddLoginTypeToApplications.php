<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLoginTypeToApplications extends Migration
{
    public function up()
    {
        $fields = [
            'login_type' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'comment'    => '登录类型：1=同域网站（同步登录），2=跨域网站（快捷登录）',
                'after'      => 'status',
            ],
        ];
        $this->forge->addColumn('applications', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('applications', 'login_type');
    }
}
