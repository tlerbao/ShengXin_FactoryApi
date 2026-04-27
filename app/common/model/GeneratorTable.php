<?php

namespace app\common\model;

use app\common\support\AndyModel;

class GeneratorTable extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'generator_table',
            'isSoftDelete' => false,
            'searchable' => [
                'table_name' => 'like',
                'table_comment' => 'like',
                'class_name' => 'like',
                'module_name' => '=',
            ],
        ];
    }

    /**
     * 关联字段信息
     */
    public function columns()
    {
        return $this->hasMany(GeneratorColumn::class, 'table_id', 'id')->order('sort asc');
    }

    /**
     * 关联关系信息
     */
    public function relations()
    {
        return $this->hasMany(GeneratorRelation::class, 'table_id', 'id')->order('sort asc');
    }
}
