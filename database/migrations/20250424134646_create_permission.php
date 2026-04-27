<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreatePermission extends Migrator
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
        $table = $this->table('permission', ['engine' => 'InnoDB', 'comment' => '权限菜单表', 'id' => 'id', 'signed' => false]);
        $table->addColumn('title', 'string', ['limit' => 15, 'default' => '', 'comment' => '菜单名称'])
            ->addColumn('meta', 'json', ['null' => true, 'comment' => '菜单元数据'])
            ->addColumn('type', 'string', ['limit' => 100, 'null' => true, 'comment' => '菜单类型'])
            ->addColumn('parent_id', 'integer', ['limit' => 11, 'default' => 0, 'signed' => false, 'comment' => '父级ID'])
            ->addColumn('level', 'string', ['limit' => 50, 'default' => '', 'comment' => '层级'])
            ->addColumn('path', 'string', ['limit' => 50, 'default' => '', 'comment' => '路由'])
            ->addColumn('active_path', 'string', ['limit' => 255, 'null' => true, 'comment' => '激活菜单'])
            ->addColumn('module', 'string', ['limit' => 20, 'default' => '', 'comment' => '模块'])
            ->addColumn('auth_code', 'string', ['limit' => 50, 'default' => '', 'comment' => '权限标识'])
            ->addColumn('component', 'string', ['limit' => 255, 'default' => '', 'comment' => '组件名称'])
            ->addColumn('status', 'tinyint', ['limit' => 3, 'default' => 1, 'comment' => '1 启用 2禁用'])
            ->addColumn('link_src', 'string', ['limit' => 255, 'default' => '', 'comment' => '外链/内嵌页地址'])
            ->addColumn('sort', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '排序字段'])
            ->addColumn('creator_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '创建人ID'])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'default' => 0, 'signed' => false, 'comment' => '创建时间'])
            ->addColumn('updated_at', 'integer', ['limit' => 11, 'default' => 0, 'signed' => false, 'comment' => '更新时间'])
            ->addColumn('deleted_at', 'integer', ['limit' => 11, 'default' => 0, 'signed' => false, 'comment' => '删除状态，0 未删除 timestamp 已删除'])
            ->create();
    }
}
