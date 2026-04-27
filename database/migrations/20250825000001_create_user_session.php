<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateUserSession extends Migrator
{
    public function change()
    {
        $table = $this->table('user_session', [
            'comment' => '用户会话管理表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('user_id', 'integer', [
            'limit' => 11,
            'comment' => '用户ID',
            'null' => false,
        ])
        ->addColumn('guard', 'string', [
            'limit' => 50,
            'comment' => '认证门面（admin、api等）',
            'null' => false,
            'default' => 'admin',
        ])
        ->addColumn('token_id', 'string', [
            'limit' => 100,
            'comment' => 'JWT Token ID(jti)',
            'null' => false,
        ])
        ->addColumn('token_hash', 'string', [
            'limit' => 64,
            'comment' => 'Token哈希值（用于快速查找）',
            'null' => false,
        ])
        ->addColumn('ip_address', 'string', [
            'limit' => 45,
            'comment' => '登录IP地址',
            'null' => true,
        ])
        ->addColumn('user_agent', 'text', [
            'comment' => '用户代理信息',
            'null' => true,
        ])
        ->addColumn('device_type', 'string', [
            'limit' => 20,
            'comment' => '设备类型（web、mobile、app）',
            'null' => true,
            'default' => 'web',
        ])
        ->addColumn('login_time', 'integer', [
            'limit' => 11,
            'comment' => '登录时间戳',
            'null' => false,
        ])
        ->addColumn('last_active_time', 'integer', [
            'limit' => 11,
            'comment' => '最后活跃时间戳',
            'null' => false,
        ])
        ->addColumn('expires_at', 'integer', [
            'limit' => 11,
            'comment' => 'Token过期时间戳',
            'null' => false,
        ])
        ->addColumn('is_active', 'boolean', [
            'comment' => '是否活跃（0-已下线，1-在线）',
            'null' => false,
            'default' => true,
        ])
        ->addColumn('logout_type', 'tinyinteger', [
            'limit' => 1,
            'comment' => '下线类型（0-主动退出，1-强制下线，2-过期下线）',
            'null' => true,
        ])
        ->addColumn('logout_time', 'integer', [
            'limit' => 11,
            'comment' => '下线时间戳',
            'null' => true,
        ])
        ->addColumn('created_at', 'integer', [
            'limit' => 11,
            'comment' => '创建时间',
            'null' => false,
        ])
        ->addColumn('updated_at', 'integer', [
            'limit' => 11,
            'comment' => '更新时间',
            'null' => false,
        ])
        ->addIndex(['user_id', 'guard'], ['name' => 'idx_user_guard'])
        ->addIndex(['token_id'], ['unique' => true, 'name' => 'uniq_token_id'])
        ->addIndex(['token_hash'], ['name' => 'idx_token_hash'])
        ->addIndex(['is_active', 'expires_at'], ['name' => 'idx_active_expires'])
        ->addIndex(['ip_address'], ['name' => 'idx_ip'])
        ->create();
    }
}