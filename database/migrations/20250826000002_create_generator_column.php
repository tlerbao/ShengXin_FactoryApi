<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateGeneratorColumn extends Migrator
{
    public function change()
    {
        $table = $this->table('generator_column', [
            'comment' => '代码生成器-表字段信息',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('table_id', 'integer', [
            'comment' => '关联的表ID',
            'null' => false,
        ])
        ->addColumn('column_name', 'string', [
            'limit' => 100,
            'comment' => '字段名',
            'null' => false,
        ])
        ->addColumn('column_comment', 'string', [
            'limit' => 200,
            'comment' => '字段备注',
            'null' => true,
        ])
        ->addColumn('column_type', 'string', [
            'limit' => 50,
            'comment' => '字段类型',
            'null' => false,
        ])
        ->addColumn('column_length', 'integer', [
            'comment' => '字段长度',
            'null' => true,
        ])
        ->addColumn('is_primary', 'boolean', [
            'comment' => '是否主键',
            'default' => false,
        ])
        ->addColumn('is_required', 'boolean', [
            'comment' => '是否必填',
            'default' => false,
        ])
        ->addColumn('is_nullable', 'boolean', [
            'comment' => '是否可空',
            'default' => true,
        ])
        ->addColumn('default_value', 'string', [
            'limit' => 200,
            'comment' => '默认值',
            'null' => true,
        ])
        ->addColumn('field_label', 'string', [
            'limit' => 100,
            'comment' => '字段标签',
            'null' => true,
        ])
        ->addColumn('form_component', 'string', [
            'limit' => 50,
            'comment' => '表单组件类型',
            'null' => true,
        ])
        ->addColumn('form_component_props', 'text', [
            'comment' => '表单组件属性(JSON)',
            'null' => true,
        ])
        ->addColumn('is_list', 'boolean', [
            'comment' => '是否在列表显示',
            'default' => true,
        ])
        ->addColumn('is_form', 'boolean', [
            'comment' => '是否在表单显示',
            'default' => true,
        ])
        ->addColumn('is_search', 'boolean', [
            'comment' => '是否作为查询条件',
            'default' => false,
        ])
        ->addColumn('search_type', 'string', [
            'limit' => 20,
            'comment' => '查询类型：=,!=,>,<,>=,<=,like,between,in',
            'null' => true,
        ])
        ->addColumn('dict_type', 'string', [
            'limit' => 100,
            'comment' => '字典类型',
            'null' => true,
        ])
        ->addColumn('validation_rules', 'text', [
            'comment' => '验证规则(JSON)',
            'null' => true,
        ])
        ->addColumn('is_sortable', 'boolean', [
            'comment' => '是否可排序',
            'default' => false,
        ])
        ->addColumn('list_width', 'integer', [
            'comment' => '列表列宽',
            'null' => true,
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
        ->addIndex(['column_name'])
        ->addIndex(['is_primary'])
        ->addIndex(['is_list'])
        ->addIndex(['is_form'])
        ->addIndex(['is_search'])
        ->addIndex(['sort'])
        ->create();
    }
}