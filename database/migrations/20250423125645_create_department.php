<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateDepartment extends Migrator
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
        $table = $this->table('department', ['engine' => 'InnoDB', 'comment' => '部门表', 'id' => 'id', 'primary_key' => ['id'], 'signed' => false]);
        $table->addColumn('department_name', 'string', ['limit' => 15, 'default' => '', 'comment' => '部门名称', 'null' => false])
            ->addColumn('parent_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '父级ID', 'null' => true, 'signed' => false])
            ->addColumn('principal', 'string', ['limit' => 20, 'default' => '', 'comment' => '负责人', 'null' => false])
            ->addColumn('mobile', 'string', ['limit' => 20, 'default' => '', 'comment' => '联系电话', 'null' => false])
            ->addColumn('email', 'string', ['limit' => 100, 'default' => '', 'comment' => '联系邮箱', 'null' => false])
            ->addColumn('creator_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '创建人ID', 'null' => false])
            ->addColumn('status', 'integer', ['limit' => 4, 'default' => 1, 'comment' => '1 正常 2 停用', 'null' => false])
            ->addColumn('sort', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '排序字段', 'null' => false])
            ->addColumn('created_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '创建时间', 'null' => false, 'signed' => false])
            ->addColumn('updated_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '更新时间', 'null' => false, 'signed' => false])
            ->addColumn('deleted_at', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '删除状态，null 未删除 timestamp 已删除', 'null' => false, 'signed' => false])
            ->addColumn('is_shop', 'integer', ['limit' => 4, 'default' => 1, 'comment' => '是否店面', 'null' => false])
            ->addColumn('brand_id', 'integer', ['limit' => 11, 'default' => 0, 'comment' => '品牌id', 'null' => false])
            ->create();
    }
}
