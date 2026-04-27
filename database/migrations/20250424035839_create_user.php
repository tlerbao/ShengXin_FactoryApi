<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateUser extends Migrator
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
        $table = $this->table('user', ['engine' => 'InnoDB', 'comment' => '用户表', 'id' => 'id', 'signed' => false, 'primary_key' => ['id']]);
        $table->addColumn('username', 'string', ['comment' => '用户名', 'default' => ''])
            ->addColumn('mobile', 'string', ['limit' => 11, 'comment' => '手机'])
            ->addColumn('fullname', 'string', ['comment' => '真实姓名'])
            ->addColumn('gender', 'integer', ['limit' => 1, 'signed' => false, 'default' => 0, 'comment' => '性别'])
            ->addColumn('email', 'string', ['limit' => 100, 'null' => true, 'comment' => '邮箱 登录'])
            ->addColumn('password', 'string', ['comment' => '用户密码'])
            ->addColumn('avatar', 'string', ['default' => '', 'comment' => '用户头像'])
            ->addColumn('birthday', 'date', ['null' => true, 'comment' => '生日'])
            ->addColumn('remember_token', 'string', ['limit' => 512, 'default' => '', 'comment' => '用户token'])
            ->addColumn('creator_id', 'integer', ['default' => 0, 'comment' => '创建人ID'])
            ->addColumn('main_department_id', 'integer', ['null' => true, 'default' => null, 'comment' => '主部门ID'])
            ->addColumn('status', 'integer', ['limit' => 1, 'default' => 1, 'comment' => '用户状态 1 正常 2 禁用'])
            ->addColumn('last_login_ip', 'string', ['limit' => 50, 'null' => true, 'comment' => '最后登录IP'])
            ->addColumn('last_login_time', 'integer', ['signed' => false, 'default' => 0, 'comment' => '最后登录时间'])
            ->addColumn('created_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '创建时间'])
            ->addColumn('updated_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '更新时间'])
            ->addColumn('deleted_at', 'integer', ['signed' => false, 'default' => 0, 'comment' => '删除状态，0未删除 >0 已删除'])
            ->addColumn('wework_userid', 'string', ['null' => true, 'comment' => '企业微信USERID'])
            ->addColumn('wechat_userid', 'string', ['null' => true, 'comment' => '微信USERID'])
            ->addIndex(['mobile'], ['unique' => true, 'name' => 'uk_mobile'])
            ->addIndex(['email'], ['unique' => true, 'name' => 'uk_email'])
            ->addIndex(['wework_userid'], ['unique' => true, 'name' => 'uk_wework_userid'])
            ->addIndex(['wechat_userid'], ['unique' => true, 'name' => 'uk_wechat_userid'])
            ->create();
    }
}
