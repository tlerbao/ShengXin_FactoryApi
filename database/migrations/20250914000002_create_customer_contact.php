<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCustomerContact extends Migrator
{
    public function change()
    {
        $table = $this->table('customer_contact', [
            'comment' => '客户联系人表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('customer_id', 'integer', [
            'comment' => '客户ID',
            'null' => false,
            'signed' => false,
        ])
        ->addColumn('contact_name', 'string', [
            'limit' => 50,
            'comment' => '联系人姓名',
            'null' => false,
            'default' => '',
        ])
        ->addColumn('contact_mobile', 'string', [
            'limit' => 50,
            'comment' => '联系人手机',
            'null' => false,
            'default' => '',
        ])
        ->addColumn('relationship', 'string', [
            'limit' => 20,
            'comment' => '与客户关系',
            'null' => true,
        ])
        ->addColumn('is_primary', 'integer', [
            'limit' => 1,
            'comment' => '是否主联系人：0=否,1=是',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('remark', 'text', [
            'comment' => '备注',
            'null' => true,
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
        ->addIndex(['customer_id'], ['unique' => false])
        ->addIndex(['contact_mobile'], ['unique' => false])
        ->addIndex(['is_primary'], ['unique' => false])
        ->addIndex(['creator_id'], ['unique' => false])
        ->addIndex(['created_at'], ['unique' => false])
        ->addForeignKey('customer_id', 'customer', 'id', ['delete' => 'CASCADE', 'update' => 'CASCADE'])
        ->create();
    }
}