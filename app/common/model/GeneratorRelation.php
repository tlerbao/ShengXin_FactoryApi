<?php

namespace app\common\model;

use app\common\support\AndyModel;

class GeneratorRelation extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'generator_relation',
            'isSoftDelete' => false,
            'searchable' => [
                'relation_name' => 'like',
                'relation_type' => '=',
                'foreign_table' => '=',
                'table_id' => '=',
            ],
        ];
    }

    /**
     * 关联表信息
     */
    public function table()
    {
        return $this->belongsTo(GeneratorTable::class, 'table_id', 'id');
    }
}
