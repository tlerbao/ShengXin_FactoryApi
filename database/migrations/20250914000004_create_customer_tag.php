<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCustomerTag extends Migrator
{
    public function change()
    {
        $table = $this->table('customer_tag', [
            'comment' => '客户标签表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('tag_name', 'string', [
            'limit' => 50,
            'comment' => '标签名称',
            'null' => false,
            'default' => '',
        ])
        ->addColumn('tag_color', 'string', [
            'limit' => 7,
            'comment' => '标签颜色（十六进制）',
            'null' => false,
            'default' => '#1890ff',
        ])
        ->addColumn('tag_description', 'text', [
            'comment' => '标签描述',
            'null' => true,
        ])
        ->addColumn('sort_order', 'integer', [
            'comment' => '排序',
            'null' => false,
            'default' => 0,
            'signed' => false,
        ])
        ->addColumn('status', 'integer', [
            'limit' => 1,
            'comment' => '状态：0=正常,1=禁用',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('created_at', 'integer', [
            'comment' => '创建时间',
            'null' => false,
            'default' => 0,
            'signed' => false,
        ])
        ->addColumn('updated_at', 'integer', [
            'comment' => '更新时间',
            'null' => false,
            'default' => 0,
            'signed' => false,
        ])
        ->addColumn('deleted_at', 'integer', [
            'comment' => '软删除字段',
            'null' => false,
            'default' => 0,
            'signed' => false,
        ])
        ->addColumn('creator_id', 'integer', [
            'comment' => '创建人ID',
            'null' => false,
            'default' => 0,
            'signed' => false,
        ])
        ->addIndex(['tag_name'], ['unique' => true])
        ->addIndex(['sort_order'], ['unique' => false])
        ->addIndex(['creator_id'], ['unique' => false])
        ->addIndex(['created_at'], ['unique' => false])
        ->create();
    }
}