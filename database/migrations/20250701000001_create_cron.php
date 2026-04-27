<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCron extends Migrator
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
        $table = $this->table('cron', ['engine' => 'InnoDB', 'collation' => 'utf8mb4_general_ci', 'comment' => '定时任务', 'id' => 'id', 'primary_key' => ['id'], 'signed' => false]);
        $table->addColumn('name', 'string', ['limit' => 100, 'null' => false, 'default' => '', 'comment' => '任务名称'])
            ->addColumn('command', 'string', ['limit' => 500, 'null' => false, 'default' => '', 'comment' => '执行命令'])
            ->addColumn('cron_expression', 'string', ['limit' => 100, 'null' => false, 'default' => '* * * * *', 'comment' => 'Cron表达式'])
            ->addColumn('timezone', 'string', ['limit' => 50, 'null' => false, 'default' => 'Asia/Shanghai', 'comment' => '时区'])
            ->addColumn('status', 'integer', ['limit' => 1, 'null' => false, 'default' => 1, 'comment' => '状态：1启用 2禁用'])
            ->addColumn('is_overlapping', 'integer', ['limit' => 1, 'null' => false, 'default' => 0, 'comment' => '是否允许重叠：1是 0否'])
            ->addColumn('timeout', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 300, 'comment' => '超时时间(秒)'])
            ->addColumn('retry_times', 'integer', ['limit' => 3, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '重试次数'])
            ->addColumn('last_run_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => true, 'default' => null, 'comment' => '上次执行时间'])
            ->addColumn('next_run_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => true, 'default' => null, 'comment' => '下次执行时间'])
            ->addColumn('run_count', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '执行次数'])
            ->addColumn('success_count', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '成功次数'])
            ->addColumn('failed_count', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '失败次数'])
            ->addColumn('last_output', 'text', ['null' => true, 'comment' => '最后输出'])
            ->addColumn('last_error', 'text', ['null' => true, 'comment' => '最后错误'])
            ->addColumn('description', 'text', ['null' => true, 'comment' => '任务描述'])
            ->addColumn('creator_id', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '创建人ID'])
            ->addColumn('creator_type', 'string', ['limit' => 50, 'null' => false, 'default' => 'admin', 'comment' => '创建人类型'])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '创建时间'])
            ->addColumn('updated_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => false, 'default' => 0, 'comment' => '更新时间'])
            ->addColumn('deleted_at', 'integer', ['limit' => 11, 'signed' => false, 'null' => true, 'default' => null, 'comment' => '删除时间'])
            ->addIndex(['cron_expression'], ['name' => 'idx_cron_expression'])
            ->addIndex(['status'], ['name' => 'idx_status'])
            ->addIndex(['creator_id'], ['name' => 'idx_creator_id'])
            ->addIndex(['created_at'], ['name' => 'idx_created_at'])
            ->create();
    }
}
