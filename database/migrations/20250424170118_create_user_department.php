<?php

use think\migration\Migrator;

class CreateUserDepartment extends Migrator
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
        $table = $this->table('user_department', ['engine' => 'InnoDB', 'comment' => '用户部门关联表']);

        $table->addColumn('user_id', 'integer', ['comment' => '用户ID', 'null' => false])
            ->addColumn('department_id', 'integer', ['comment' => '部门ID', 'null' => false])
            ->addColumn('created_at', 'datetime', ['comment' => '创建时间', 'default' => 'CURRENT_TIMESTAMP'])
            ->addColumn('updated_at', 'datetime', ['comment' => '更新时间', 'default' => 'CURRENT_TIMESTAMP', 'update' => 'CURRENT_TIMESTAMP'])
            ->addIndex(['user_id', 'department_id'], ['unique' => true])
            ->create();
    }
}
