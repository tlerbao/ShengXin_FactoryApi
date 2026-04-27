<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateUserJob extends Migrator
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
        $table = $this->table('user_job', ['engine' => 'InnoDB', 'charset' => 'utf8', 'comment' => '用户岗位关联表', 'id' => false, 'primary_key' => ['user_id', 'job_id']]);
        $table->addColumn('user_id', 'integer', ['signed' => false, 'null' => false, 'comment' => '用户ID'])
            ->addColumn('job_id', 'integer', ['signed' => false, 'null' => false, 'comment' => '岗位ID'])
            ->addColumn('creator_id', 'integer', ['default' => 0, 'null' => false, 'comment' => '创建人ID'])
            ->addIndex(['user_id'], ['name' => 'idx_user_id'])
            ->addIndex(['job_id'], ['name' => 'idx_job_id'])
            ->create();
    }
}
