<?php

use Phinx\Migration\AbstractMigration;

class AlterCustomerTagAddGroupFields extends AbstractMigration
{
    /**
     * Change Method.
     */
    public function change(): void
    {
        $table = $this->table('customer_tag');
        
        // 添加新字段
        $table->addColumn('group_id', 'integer', [
            'signed' => false,
            'null' => true,
            'comment' => '所属分组ID',
            'after' => 'id',
        ])
        ->addColumn('code', 'string', [
            'limit' => 50,
            'null' => true,
            'comment' => '标签编码',
            'after' => 'tag_name',
        ])
        ->addColumn('is_system', 'boolean', [
            'default' => false,
            'comment' => '是否系统标签',
            'after' => 'code',
        ])
        ->addColumn('is_auto', 'boolean', [
            'default' => false,
            'comment' => '是否自动标签',
            'after' => 'is_system',
        ])
        ->addIndex(['group_id'], ['name' => 'idx_customer_tag_group_id'])
        ->addIndex(['code'], ['name' => 'idx_customer_tag_code'])
        ->addIndex(['is_system'], ['name' => 'idx_customer_tag_is_system'])
        ->addIndex(['is_auto'], ['name' => 'idx_customer_tag_is_auto'])
        ->update();
    }
}