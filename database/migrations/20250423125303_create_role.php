<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateRole extends Migrator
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
        $table = $this->table('role', ['engine' => 'InnoDB', 'comment' => '角色表', 'id' => 'id', 'primary_key' => ['id'], 'signed' => false]);
        $table->addColumn('role_name', 'string', ['limit' => 15, 'default' => '', 'comment' => '角色名', 'null' => false])
            ->addColumn('identify', 'string', ['limit' => 20, 'comment' => '角色的标识，用英文表示，用于后台路由权限', 'null' => true])
            ->addColumn('parent_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '父级ID', 'null' => false, 'signed' => false])
            ->addColumn('description', 'string', ['limit' => 255, 'default' => '', 'comment' => '角色备注', 'null' => false])
            ->addColumn('data_range', 'integer', ['limit' => 4, 'default' => 0, 'comment' => '1 全部数据 2 自定义数据 3 仅本人数据 4 部门数据 5 部门及以下数据', 'null' => false])
            ->addColumn('sort', 'integer', ['limit' => 11, 'default' => 100, 'comment' => '排序', 'null' => false])
            ->addColumn('status', 'tinyint', ['limit' => 3, 'default' => 1, 'comment' => '状态：1启用 2禁用', 'null' => false])
            ->addColumn('creator_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '创建人ID', 'null' => false])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '创建时间', 'null' => false, 'signed' => false])
            ->addColumn('updated_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '更新时间', 'null' => false, 'signed' => false])
            ->addColumn('deleted_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '删除状态，0未删除 >0 已删除', 'null' => false, 'signed' => false])
            ->create();
    }
}
