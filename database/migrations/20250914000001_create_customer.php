<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateCustomer extends Migrator
{
    public function change()
    {
        $table = $this->table('customer', [
            'comment' => '客户表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('customer_name', 'string', [
            'limit' => 50,
            'comment' => '客户姓名',
            'null' => false,
            'default' => '',
        ])
        ->addColumn('gender', 'string', [
            'limit' => 10,
            'comment' => '性别',
            'null' => true,
        ])
        ->addColumn('mobile', 'string', [
            'limit' => 50,
            'comment' => '手机',
            'null' => false,
            'default' => '',
        ])
        ->addColumn('ethnicity', 'integer', [
            'limit' => 1,
            'comment' => '民族',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('age_group', 'integer', [
            'limit' => 1,
            'comment' => '年龄段',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('source', 'integer', [
            'limit' => 1,
            'comment' => '来源',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('region', 'integer', [
            'limit' => 1,
            'comment' => '区域',
            'null' => false,
            'default' => 0,
        ])
        ->addColumn('community', 'string', [
            'limit' => 255,
            'comment' => '小区',
            'null' => true,
        ])
        ->addColumn('community_id', 'integer', [
            'comment' => '小区 ID',
            'null' => true,
        ])
        ->addColumn('birthday', 'date', [
            'comment' => '生日',
            'null' => false,
        ])
        ->addColumn('level', 'integer', [
            'limit' => 1,
            'comment' => '级别',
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
        ->addIndex(['mobile'], ['unique' => false])
        ->addIndex(['customer_name'], ['unique' => false])
        ->addIndex(['source'], ['unique' => false])
        ->addIndex(['level'], ['unique' => false])
        ->addIndex(['creator_id'], ['unique' => false])
        ->addIndex(['created_at'], ['unique' => false])
        ->create();
    }
}