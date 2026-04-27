<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateLogLogin extends Migrator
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
        $table = $this->table('log_login', ['engine' => 'InnoDB', 'comment' => '登录日志表']);
        $table->addColumn('user_id', 'integer', ['null' => false, 'default' => 0, 'comment' => '用户ID'])
            ->addColumn('guard', 'string', ['limit' => 50, 'null' => false, 'default' => '', 'comment' => '登录门面'])
            ->addColumn('username', 'string', ['limit' => 50, 'null' => false, 'default' => '', 'comment' => '用户名'])
            ->addColumn('login_ip', 'string', ['limit' => 50, 'null' => false, 'default' => '', 'comment' => '登录IP'])
            ->addColumn('browser', 'string', ['limit' => 255, 'null' => false, 'default' => '', 'comment' => '浏览器'])
            ->addColumn('os', 'string', ['limit' => 100, 'null' => false, 'default' => '', 'comment' => '操作系统'])
            ->addColumn('login_time', 'integer', ['null' => false, 'default' => 0, 'comment' => '登录时间'])
            ->addColumn('status', 'boolean', ['null' => false, 'default' => 1, 'comment' => '登录状态：1成功 0失败'])
            ->addColumn('failure_reason', 'string', ['limit' => 255, 'null' => true, 'default' => '', 'comment' => '失败原因'])
            ->addColumn('location', 'string', ['limit' => 255, 'null' => true, 'default' => '', 'comment' => '登录位置'])
            ->addColumn('device_type', 'string', ['limit' => 50, 'null' => true, 'default' => '', 'comment' => '设备类型'])
            ->addColumn('created_at', 'integer', ['null' => false, 'default' => 0, 'comment' => '创建时间'])
            ->addIndex(['user_id'], ['name' => 'idx_user_id'])
            ->addIndex(['login_time'], ['name' => 'idx_login_time'])
            ->create();
    }
}
