<?php

use think\migration\Migrator;
use think\migration\db\Column;

class AlterConfigAddPropsPlaceholder extends Migrator
{
    public function up()
    {
        $table = $this->table('config');
        
        $table->addColumn('placeholder', 'string', [
            'limit' => 255,
            'comment' => '组件占位符文本',
            'null' => true,
            'after' => 'options',
        ])
        ->addColumn('props', 'text', [
            'comment' => '组件属性配置（JSON）',
            'null' => true,
            'after' => 'placeholder',
        ])
        ->update();
    }
    
    public function down()
    {
        $table = $this->table('config');
        
        $table->removeColumn('placeholder')
              ->removeColumn('props')
              ->update();
    }
}
