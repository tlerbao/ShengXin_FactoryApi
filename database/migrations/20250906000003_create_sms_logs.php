<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateSmsLogs extends Migrator
{
    public function change()
    {
        $table = $this->table('sms_logs', [
            'comment' => '短信发送记录表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('provider_id', 'integer', [
            'comment' => '服务商ID',
            'default' => 0,
        ])
            ->addColumn('template_id', 'integer', [
                'comment' => '模板ID',
                'default' => 0,
            ])
            ->addColumn('gateway', 'string', [
                'limit' => 50,
                'comment' => '网关标识',
                'null' => true,
            ])
            ->addColumn('mobile', 'string', [
                'limit' => 20,
                'comment' => '手机号码',
                'null' => false,
            ])
            ->addColumn('content', 'text', [
                'comment' => '发送内容',
                'null' => false,
            ])
            ->addColumn('variables', 'json', [
                'comment' => '模板变量值',
                'null' => true,
            ])
            ->addColumn('status', 'integer', [
                'limit' => 1,
                'comment' => '发送状态(0:发送中,1:成功,2:失败)',
                'default' => 0,
            ])
            ->addColumn('result', 'json', [
                'comment' => '发送结果详情',
                'null' => true,
            ])
            ->addColumn('error_msg', 'string', [
                'limit' => 500,
                'comment' => '错误信息',
                'null' => true,
            ])
            ->addColumn('sent_at', 'integer', [
                'comment' => '发送时间',
                'default' => 0,
            ])
            ->addColumn('cost', 'decimal', [
                'precision' => 10,
                'scale' => 4,
                'comment' => '发送费用',
                'default' => 0.0000,
            ])
            ->addColumn('ip', 'string', [
                'limit' => 50,
                'comment' => '发送IP',
                'null' => true,
            ])
            ->addColumn('user_agent', 'string', [
                'limit' => 500,
                'comment' => '用户代理',
                'null' => true,
            ])
            ->addColumn('business_type', 'string', [
                'limit' => 50,
                'comment' => '业务类型',
                'null' => true,
            ])
            ->addColumn('business_id', 'integer', [
                'comment' => '业务ID',
                'default' => 0,
            ])
            ->addColumn('creator_id', 'integer', [
                'comment' => '发送人ID',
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
            ->addColumn('gateway_errors', 'json', [
                'comment' => '网关错误详情',
                'null' => true,
            ])
            ->addIndex(['provider_id', 'template_id'])
            ->addIndex(['mobile'])
            ->addIndex(['status'])
            ->addIndex(['sent_at'])
            ->addIndex(['business_type', 'business_id'])
            ->create();
    }
}
