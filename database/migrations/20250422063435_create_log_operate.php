<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateLogOperate extends Migrator
{
    /**
     * Change Method.
     *
     * Write your reversible migrations using this method.
     *
     * More information on writing migrations is available here:
     * http://docs.phinx.org/en/latest/migrations.html#the-abstractmigration-class
     *
     * The following commands can be used in this method and Phinx will
     * automatically reverse them when rolling back:
     *
     *    createTable
     *    renameTable
     *    addColumn
     *    renameColumn
     *    addIndex
     *    addForeignKey
     *
     * Remember to call "create()" or "update()" and NOT "save()" when working
     * with the Table class.
     */
    public function change()
    {
        $table = $this->table('log_operate', ['engine' => 'InnoDB', 'collation' => 'utf8mb4_general_ci', 'comment' => '操作日志', 'id' => 'id', 'primary_key' => ['id'], 'signed' => false]);
        $table->addColumn('module', 'string', ['limit' => 50, 'null' => false, 'default' => '', 'comment' => '模块名称'])
            ->addColumn('operate', 'string', ['limit' => 100, 'null' => false, 'default' => '', 'comment' => '操作模块'])
            ->addColumn('route', 'string', ['limit' => 100, 'null' => false, 'default' => '', 'comment' => '路由'])
            ->addColumn('params', 'text', ['null' => true, 'comment' => '参数'])
            ->addColumn('ip', 'string', ['limit' => 50, 'null' => false, 'default' => '', 'comment' => 'IP地址'])
            ->addColumn('creator_id', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '创建人ID'])
            ->addColumn('method', 'string', ['limit' => 20, 'null' => false, 'default' => '', 'comment' => '请求方法'])
            ->addColumn('description', 'string', ['limit' => 255, 'null' => false, 'default' => '', 'comment' => '操作描述'])
            ->addColumn('status', 'integer', ['limit' => 1, 'null' => false, 'default' => 1, 'comment' => '操作状态：1成功 0失败'])
            ->addColumn('error_message', 'string', ['limit' => 500, 'null' => true, 'default' => '', 'comment' => '错误信息'])
            ->addColumn('http_code', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 200, 'comment' => 'HTTP状态码'])
            ->addColumn('start_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '请求开始时间'])
            ->addColumn('time_taken', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '请求处理耗时(毫秒)'])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '创建时间'])
            ->addIndex(['creator_id'], ['name' => 'idx_creator_id'])
            ->addIndex(['created_at'], ['name' => 'idx_created_at'])
            ->addIndex(['start_at'], ['name' => 'idx_start_at'])
            ->create();
    }
}
