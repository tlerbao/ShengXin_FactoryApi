<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateConfig extends Migrator
{
    public function change()
    {
        $table = $this->table('config', [
            'comment' => '系统配置表',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('group', 'string', [
            'limit' => 50,
            'comment' => '配置分组，如 upload、site',
            'null' => false,
        ])
        ->addColumn('title', 'string', [
            'limit' => 100,
            'comment' => '配置标题',
            'null' => false,
        ])
        ->addColumn('key', 'string', [
            'limit' => 100,
            'comment' => '配置标识（唯一）',
            'null' => false,
        ])
        ->addColumn('value', 'text', [
            'comment' => '配置值（JSON 或字符串）',
            'null' => true,
        ])
        ->addColumn('component', 'string', [
            'limit' => 50,
            'comment' => '前端组件类型，如 input、select、upload',
            'null' => false,
        ])
        ->addColumn('options', 'text', [
            'comment' => '可选项（JSON），用于 select/radio',
            'null' => true,
        ])
        ->addColumn('instance', 'string', [
            'limit' => 100,
            'comment' => '实例标识，如 qiniu_main、tencent_cos_backup',
            'null' => true,
        ])
        ->addColumn('parent_key', 'string', [
            'limit' => 100,
            'comment' => '父配置标识',
            'null' => true,
        ])
        ->addColumn('parent_value', 'string', [
            'limit' => 100,
            'comment' => '当父配置值等于该值时显示',
            'null' => true,
        ])
        ->addColumn('parent_condition', 'string', [
            'limit' => 100,
            'comment' => '父配置匹配条件（=、!=、in、not_in、>、<、>=、<=）',
            'null' => true,
            'default' => '=',
        ])
        ->addColumn('is_system', 'boolean', [
            'comment' => '是否系统内置（不能删除）',
            'default' => false,
        ])
        ->addColumn('sort', 'integer', [
            'comment' => '排序',
            'default' => 0,
        ])
        ->addColumn('remark', 'string', [
            'limit' => 255,
            'comment' => '备注',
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
        ->addIndex(['key'], ['unique' => true])
        ->addIndex(['group'])
        ->addIndex(['instance'])
        ->addIndex(['parent_key'])
        ->create();
    }
}
