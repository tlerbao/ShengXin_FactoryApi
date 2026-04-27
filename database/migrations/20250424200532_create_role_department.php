<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateRoleDepartment extends Migrator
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
        $table = $this->table('role_department', ['engine' => 'InnoDB', 'charset' => 'utf8', 'comment' => '角色-部门关联表', 'id' => false, 'primary_key' => ['role_id', 'department_id']]);
        $table->addColumn('role_id', 'integer', ['signed' => false, 'null' => false, 'comment' => '角色ID'])
            ->addColumn('department_id', 'integer', ['signed' => false, 'null' => false, 'comment' => '部门ID'])
            ->addColumn('creator_id', 'integer', ['default' => 0, 'null' => false, 'comment' => '创建人ID'])
            ->addIndex(['role_id'], ['name' => 'idx_role_id'])
            ->addIndex(['department_id'], ['name' => 'idx_department_id'])
            ->create();
    }
}
