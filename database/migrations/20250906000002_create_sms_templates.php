<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateSmsTemplates extends Migrator
{
    public function change()
    {
        $table = $this->table('sms_templates', [
            'comment' => '短信模板表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('name', 'string', [
            'limit' => 100,
            'comment' => '模板名称',
            'null' => false,
        ])
            ->addColumn('code', 'string', [
                'limit' => 50,
                'comment' => '模板编号/标识',
                'null' => false,
            ])
            ->addColumn('template_id', 'string', [
                'limit' => 100,
                'comment' => '服务商模板ID',
                'null' => false,
            ])
            ->addColumn('content', 'text', [
                'comment' => '模板内容',
                'null' => false,
            ])
            ->addColumn('variables', 'json', [
                'comment' => '模板变量定义',
                'null' => true,
            ])
            ->addColumn('type', 'string', [
                'comment' => '模板类型(1:验证码,2:通知,3:营销)',
                'null' => false,
            ])
            ->addColumn('status', 'integer', [
                'limit' => 1,
                'comment' => '审核状态(0:待审核,1:已通过,2:被拒绝)',
                'default' => 0,
            ])
            ->addColumn('remark', 'string', [
                'limit' => 255,
                'comment' => '备注说明',
                'null' => true,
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
            ->addIndex(['code'], ['unique' => true])
            ->addIndex(['type'])
            ->addIndex(['status'])
            ->create();
    }
}
