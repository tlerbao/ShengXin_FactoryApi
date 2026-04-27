<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateJob extends Migrator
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
        $table = $this->table('job', ['engine' => 'InnoDB', 'charset' => 'utf8', 'comment' => '岗位表', 'id' => 'id', 'signed' => false, 'primary_key' => ['id']]);
        $table->addColumn('job_name', 'string', ['limit' => 15, 'default' => '', 'null' => false, 'comment' => '岗位名称'])
            ->addColumn('coding', 'string', ['limit' => 50, 'default' => '', 'null' => false, 'comment' => '编码'])
            ->addColumn('creator_id', 'integer', ['default' => 0, 'null' => false, 'comment' => '创建人ID'])
            ->addColumn('status', 'integer', ['limit' => \Phinx\Db\Adapter\MysqlAdapter::INT_TINY, 'default' => 1, 'null' => false, 'comment' => '1 正常 2 停用'])
            ->addColumn('sort', 'integer', ['default' => 0, 'null' => false, 'comment' => '排序字段'])
            ->addColumn('description', 'string', ['limit' => 255, 'default' => '', 'null' => false, 'comment' => '描述'])
            ->addColumn('created_at', 'integer', ['signed' => false, 'default' => 0, 'null' => false, 'comment' => '创建时间'])
            ->addColumn('updated_at', 'integer', ['signed' => false, 'default' => 0, 'null' => false, 'comment' => '更新时间'])
            ->addColumn('deleted_at', 'integer', ['signed' => false, 'default' => 0, 'null' => false, 'comment' => '删除状态，null 未删除 timestamp 已删除'])
            ->create();
    }
}
