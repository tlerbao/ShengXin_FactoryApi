<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateGeneratorRelation extends Migrator
{
    public function change()
    {
        $table = $this->table('generator_relation', [
            'comment' => '代码生成器-表关联关系',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('table_id', 'integer', [
            'comment' => '关联的表ID',
            'null' => false,
        ])
        ->addColumn('relation_type', 'string', [
            'limit' => 20,
            'comment' => '关联类型：hasOne,hasMany,belongsTo,belongsToMany',
            'null' => false,
        ])
        ->addColumn('relation_name', 'string', [
            'limit' => 100,
            'comment' => '关联名称',
            'null' => false,
        ])
        ->addColumn('foreign_table', 'string', [
            'limit' => 100,
            'comment' => '关联表名',
            'null' => false,
        ])
        ->addColumn('foreign_key', 'string', [
            'limit' => 100,
            'comment' => '外键字段',
            'null' => false,
        ])
        ->addColumn('local_key', 'string', [
            'limit' => 100,
            'comment' => '本地键字段',
            'null' => true,
        ])
        ->addColumn('pivot_table', 'string', [
            'limit' => 100,
            'comment' => '中间表(多对多关联)',
            'null' => true,
        ])
        ->addColumn('relation_model', 'string', [
            'limit' => 100,
            'comment' => '关联模型类名',
            'null' => true,
        ])
        ->addColumn('display_field', 'string', [
            'limit' => 100,
            'comment' => '显示字段',
            'null' => true,
        ])
        ->addColumn('is_show_in_list', 'boolean', [
            'comment' => '是否在列表中显示',
            'default' => false,
        ])
        ->addColumn('is_show_in_form', 'boolean', [
            'comment' => '是否在表单中显示',
            'default' => false,
        ])
        ->addColumn('sort', 'integer', [
            'comment' => '排序',
            'default' => 0,
        ])
        ->addColumn('created_at', 'datetime', [
            'comment' => '创建时间',
            'null' => true,
        ])
        ->addColumn('updated_at', 'datetime', [
            'comment' => '更新时间',
            'null' => true,
        ])
        ->addIndex(['table_id'])
        ->addIndex(['relation_type'])
        ->addIndex(['foreign_table'])
        ->create();
    }
}