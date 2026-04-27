<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateSmsProviders extends Migrator
{
    public function change()
    {
        $table = $this->table('sms_providers', [
            'comment' => '短信服务商配置表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('name', 'string', [
            'limit' => 50,
            'comment' => '服务商名称',
            'null' => false,
        ])
            ->addColumn('driver', 'string', [
                'limit' => 20,
                'comment' => '服务商标识(aliyun,tencent,yunpian等)',
                'null' => false,
            ])
            ->addColumn('config', 'json', [
                'comment' => '服务商配置信息(AccessKey、SecretKey等)',
                'null' => false,
            ])
            ->addColumn('is_default', 'boolean', [
                'comment' => '是否默认服务商',
                'default' => false,
            ])
            ->addColumn('status', 'boolean', [
                'comment' => '状态(0:禁用,1:启用)',
                'default' => true,
            ])
            ->addColumn('sort', 'integer', [
                'comment' => '排序',
                'default' => 0,
            ])
            ->addColumn('creator_id', 'integer', [
                'comment' => '创建人ID',
                'default' => 0,
            ])
            ->addColumn('created_at', 'integer', [
                'comment' => '创建时间',
                'default' => 0,
            ])
            ->addColumn('updated_at', 'integer', [
                'comment' => '更新时间',
                'default' => 0,
            ])
            ->addColumn('deleted_at', 'integer', [
                'comment' => '删除时间',
                'default' => 0,
            ])
            ->addIndex(['driver'])
            ->addIndex(['status'])
            ->create();
    }
}
