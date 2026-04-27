<?php

use think\migration\Migrator;
use think\migration\db\Column;

class CreateGeneratorConfig extends Migrator
{
    public function change()
    {
        $table = $this->table('generator_config', [
            'comment' => '代码生成器-生成配置',
            'id' => 'id',
            'signed' => false,
        ]);

        $table->addColumn('table_id', 'integer', [
            'comment' => '关联的表ID',
            'null' => false,
        ])
        ->addColumn('config_key', 'string', [
            'limit' => 100,
            'comment' => '配置键名',
            'null' => false,
        ])
        ->addColumn('config_value', 'text', [
            'comment' => '配置值(JSON)',
            'null' => true,
        ])
        ->addColumn('config_type', 'string', [
            'limit' => 50,
            'comment' => '配置类型：template,feature,path等',
            'null' => false,
        ])
        ->addColumn('description', 'string', [
            'limit' => 200,
            'comment' => '配置描述',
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
        ->addIndex(['table_id'])
        ->addIndex(['config_key'])
        ->addIndex(['config_type'])
        ->create();
    }
}