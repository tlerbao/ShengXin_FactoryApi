<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCustomerFollow extends Migrator
{
    public function change()
    {
        $table = $this->table('customer_follow', [
            'comment' => '客户跟进记录表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('customer_id', 'integer', [
            'comment' => '客户ID',
            'null' => false,
            'signed' => false,
        ])
        ->addColumn('follow_type', 'integer', [
            'limit' => 1,
            'comment' => '跟进类型：1=电话,2=微信,3=面谈,4=其他',
            'null' => false,
            'default' => 1,
        ])
        ->addColumn('follow_content', 'text', [
            'comment' => '跟进内容',
            'null' => false,
        ])
        ->addColumn('follow_result', 'integer', [
            'limit' => 1,
            'comment' => '跟进结果：1=有意向,2=无意向,3=需要再跟进,4=已成交',
            'null' => false,
            'default' => 3,
        ])
        ->addColumn('next_follow_time', 'datetime', [
            'comment' => '下次跟进时间',
            'null' => true,
        ])
        ->addColumn('follow_time', 'datetime', [
            'comment' => '本次跟进时间',
            'null' => false,
        ])
        ->addColumn('attachments', 'text', [
            'comment' => '附件（JSON格式）',
            'null' => true,
        ])
        ->addColumn('status', 'integer', [
            'limit' => 1,
            'comment' => '状态：0=正常,1=删除',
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
        ->addIndex(['customer_id'], ['unique' => false])
        ->addIndex(['follow_type'], ['unique' => false])
        ->addIndex(['follow_result'], ['unique' => false])
        ->addIndex(['follow_time'], ['unique' => false])
        ->addIndex(['next_follow_time'], ['unique' => false])
        ->addIndex(['creator_id'], ['unique' => false])
        ->addIndex(['created_at'], ['unique' => false])
        ->addForeignKey('customer_id', 'customer', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
        ->create();
    }
}