<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCustomerTagRelation extends Migrator
{
    public function change()
    {
        $table = $this->table('customer_tag_relation', [
            'comment' => '客户标签关联表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('customer_id', 'integer', [
            'comment' => '客户ID',
            'null' => false,
            'signed' => false,
        ])
        ->addColumn('tag_id', 'integer', [
            'comment' => '标签ID',
            'null' => false,
            'signed' => false,
        ])
        ->addColumn('created_at', 'integer', [
            'comment' => '创建时间',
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
        ->addIndex(['tag_id'], ['unique' => false])
        ->addIndex(['customer_id', 'tag_id'], ['unique' => true, 'name' => 'customer_tag_unique'])
        ->addIndex(['creator_id'], ['unique' => false])
        ->addIndex(['created_at'], ['unique' => false])
        ->addForeignKey('customer_id', 'customer', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
        ->addForeignKey('tag_id', 'customer_tag', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
        ->create();
    }
}