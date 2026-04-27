<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCronLog extends Migrator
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
        $table = $this->table('cron_log', ['engine' => 'InnoDB', 'collation' => 'utf8mb4_general_ci', 'comment' => '定时任务执行日志', 'id' => 'id', 'primary_key' => ['id'], 'signed' => false]);
        $table->addColumn('cron_id', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '定时任务ID'])
            ->addColumn('command', 'string', ['limit' => 500, 'null' => false, 'default' => '', 'comment' => '执行命令'])
            ->addColumn('start_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '开始执行时间'])
            ->addColumn('end_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => true, 'default' => null, 'comment' => '结束执行时间'])
            ->addColumn('consuming', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '执行耗时(秒)'])
            ->addColumn('status', 'integer', ['limit' => 1, 'null' => false, 'default' => 1, 'comment' => '执行状态：1成功 2失败'])
            ->addColumn('output', 'longtext', ['null' => true, 'comment' => '执行输出'])
            ->addColumn('error_message', 'longtext', ['null' => true, 'comment' => '错误信息'])
            ->addColumn('server_ip', 'string', ['limit' => 50, 'null' => true, 'default' => '', 'comment' => '服务器IP'])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '创建时间'])
            ->addColumn('deleted_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => true, 'default' => null, 'comment' => '删除时间'])
            ->addIndex(['cron_id'], ['name' => 'idx_cron_id'])
            ->addIndex(['status'], ['name' => 'idx_status'])
            ->addIndex(['start_at'], ['name' => 'idx_start_at'])
            ->addIndex(['created_at'], ['name' => 'idx_created_at'])
            ->create();
    }
}
