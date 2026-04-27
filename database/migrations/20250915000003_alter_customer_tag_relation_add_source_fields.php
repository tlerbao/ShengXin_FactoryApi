<?php

use Phinx\Migration\AbstractMigration;

class AlterCustomerTagRelationAddSourceFields extends AbstractMigration
{
    /**
     * Change Method.
     */
    public function change(): void
    {
        $table = $this->table('customer_tag_relation');
        
        // 添加新字段
        $table->addColumn('source', 'enum', [
            'values' => ['manual', 'auto'],
            'default' => 'manual',
            'comment' => '标签来源：manual=手动，auto=自动',
            'after' => 'tag_id',
        ])
        ->addColumn('created_by', 'integer', [
            'signed' => false,
            'null' => true,
            'comment' => '创建人ID',
            'after' => 'source',
        ])
        ->addIndex(['source'], ['name' => 'idx_customer_tag_relation_source'])
        ->addIndex(['created_by'], ['name' => 'idx_customer_tag_relation_created_by'])
        ->update();
    }
}