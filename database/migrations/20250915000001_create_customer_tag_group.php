<?php

use Phinx\Migration\AbstractMigration;

class CreateCustomerTagGroup extends AbstractMigration
{
    /**
     * Change Method.
     */
    public function change(): void
    {
        $table = $this->table('customer_tag_group', [
            'id' => false,
            'primary_key' => ['id'],
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => '客户标签分组表',
        ]);
        
        $table->addColumn('id', 'integer', [
            'identity' => true,
            'signed' => false,
            'comment' => '主键ID',
        ])
        ->addColumn('name', 'string', [
            'limit' => 50,
            'comment' => '分组名称',
        ])
        ->addColumn('code', 'string', [
            'limit' => 50,
            'comment' => '分组编码',
        ])
        ->addColumn('type', 'enum', [
            'values' => ['single', 'multiple'],
            'default' => 'multiple',
            'comment' => '分组类型：single=单选，multiple=多选',
        ])
        ->addColumn('is_system', 'boolean', [
            'default' => false,
            'comment' => '是否系统分组',
        ])
        ->addColumn('sort_order', 'integer', [
            'default' => 0,
            'comment' => '排序',
        ])
        ->addColumn('status', 'boolean', [
            'default' => true,
            'comment' => '状态：1=启用，0=禁用',
        ])
        ->addColumn('created_at', 'timestamp', [
            'default' => 'CURRENT_TIMESTAMP',
            'comment' => '创建时间',
        ])
        ->addColumn('updated_at', 'timestamp', [
            'default' => 'CURRENT_TIMESTAMP',
            'update' => 'CURRENT_TIMESTAMP',
            'comment' => '更新时间',
        ])
        ->addIndex(['code'], ['unique' => true, 'name' => 'idx_customer_tag_group_code'])
        ->addIndex(['status'], ['name' => 'idx_customer_tag_group_status'])
        ->addIndex(['sort_order'], ['name' => 'idx_customer_tag_group_sort'])
        ->create();
    }
}