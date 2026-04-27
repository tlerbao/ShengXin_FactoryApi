<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateGeneratorTable extends Migrator
{
    public function change()
    {
        $table = $this->table('generator_table', [
            'comment' => '代码生成器-数据表信息',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('table_name', 'string', [
            'limit' => 100,
            'comment' => '表名',
            'null' => false,
        ])
        ->addColumn('table_comment', 'string', [
            'limit' => 200,
            'comment' => '表备注',
            'null' => true,
        ])
        ->addColumn('class_name', 'string', [
            'limit' => 100,
            'comment' => '类名',
            'null' => false,
        ])
        ->addColumn('module_name', 'string', [
            'limit' => 50,
            'comment' => '模块名',
            'null' => false,
        ])
        ->addColumn('controller_name', 'string', [
            'limit' => 100,
            'comment' => '控制器名',
            'null' => true,
        ])
        ->addColumn('entity_name', 'string', [
            'limit' => 100,
            'comment' => 'Entity名',
            'null' => true,
        ])
        ->addColumn('model_name', 'string', [
            'limit' => 100,
            'comment' => 'Model名',
            'null' => true,
        ])
        ->addColumn('menu_name', 'string', [
            'limit' => 100,
            'comment' => '菜单名称',
            'null' => true,
        ])
        ->addColumn('menu_parent_id', 'integer', [
            'comment' => '父级菜单ID',
            'null' => true,
        ])
        ->addColumn('menu_icon', 'string', [
            'limit' => 50,
            'comment' => '菜单图标',
            'null' => true,
        ])
        ->addColumn('menu_sort', 'integer', [
            'comment' => '菜单排序',
            'default' => 100,
        ])
        ->addColumn('is_paginate', 'boolean', [
            'comment' => '是否分页',
            'default' => true,
        ])
        ->addColumn('is_tree', 'boolean', [
            'comment' => '是否树形结构',
            'default' => false,
        ])
        ->addColumn('tree_id', 'string', [
            'limit' => 50,
            'comment' => '树形结构ID字段',
            'null' => true,
        ])
        ->addColumn('tree_parent_id', 'string', [
            'limit' => 50,
            'comment' => '树形结构父ID字段',
            'null' => true,
        ])
        ->addColumn('tree_name', 'string', [
            'limit' => 50,
            'comment' => '树形结构名称字段',
            'null' => true,
        ])
        ->addColumn('is_export', 'boolean', [
            'comment' => '是否支持导出',
            'default' => false,
        ])
        ->addColumn('is_batch_delete', 'boolean', [
            'comment' => '是否支持批量删除',
            'default' => true,
        ])
        ->addColumn('delete_type', 'tinyinteger', [
            'comment' => '删除类型：1软删除 2物理删除',
            'default' => 1,
        ])
        ->addColumn('auto_create_menu', 'boolean', [
            'comment' => '是否自动创建菜单',
            'default' => false,
        ])
        ->addColumn('generate_path', 'string', [
            'limit' => 200,
            'comment' => '生成路径',
            'null' => true,
        ])
        ->addColumn('author', 'string', [
            'limit' => 50,
            'comment' => '作者',
            'null' => true,
        ])
        ->addColumn('created_at', 'datetime', [
            'comment' => '创建时间',
            'null' => true,
        ])
        ->addColumn('updated_at', 'datetime', [
            'comment' => '更新时间',
            'null' => true,
        ])
        ->addIndex(['table_name'], ['unique' => true])
        ->addIndex(['module_name'])
        ->addIndex(['class_name'])
        ->create();
    }
}