<?php

use Phinx\Migration\AbstractMigration;

class CreateCustomerTagRule extends AbstractMigration
{
    /**
     * Change Method.
     */
    public function change(): void
    {
        $table = $this->table('customer_tag_rule', [
            'id' => false,
            'primary_key' => ['id'],
            'engine' => 'InnoDB',
            'collation' => 'utf8mb4_unicode_ci',
            'comment' => '客户自动标签规则表',
        ]);
        
        $table->addColumn('id', 'integer', [
            'identity' => true,
            'signed' => false,
            'comment' => '主键ID',
        ])
        ->addColumn('tag_id', 'integer', [
            'signed' => false,
            'comment' => '关联标签ID',
        ])
        ->addColumn('rule_name', 'string', [
            'limit' => 100,
            'comment' => '规则名称',
        ])
        ->addColumn('conditions', 'text', [
            'comment' => '触发条件（JSON格式）',
        ])
        ->addColumn('is_active', 'boolean', [
            'default' => true,
            'comment' => '是否启用',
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
        ->addIndex(['tag_id'], ['name' => 'idx_customer_tag_rule_tag_id'])
        ->addIndex(['is_active'], ['name' => 'idx_customer_tag_rule_is_active'])
        ->addForeignKey('tag_id', 'customer_tag', 'id', [
            'delete' => 'CASCADE',
            'update' => 'CASCADE',
            'constraint' => 'fk_customer_tag_rule_tag',
        ])
        ->create();
    }
}