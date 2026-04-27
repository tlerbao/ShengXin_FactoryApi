<?php

use think\migration\Seeder;

class UserSeed extends Seeder
{
    /**
     * Run Method.
     *
     * 编写数据填充逻辑
     * @return void
     */
    public function run(): void
    {
        $data = [
            [
                'username'          => 'admin',
                'mobile'            => '13624858884',
                'fullname'          => '超级管理员',
                'gender'            => 1,
                'email'             => 'admin@example.com',
                'password'          => password_hash('designweb', PASSWORD_DEFAULT),
                'avatar'            => '',
                'birthday'          => null,
                'remember_token'    => '',
                'creator_id'        => 0,
                'main_department_id' => null,
                'status'            => 1,
                'last_login_ip'     => '',
                'last_login_time'   => 0,
                'created_at'        => time(),
                'updated_at'        => time(),
                'deleted_at'        => 0,
                'wework_userid'     => null,
                'wechat_userid'     => null,
            ]
        ];

        $this->table('user')->insert($data)->saveData();
    }
}
