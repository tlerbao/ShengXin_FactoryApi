<?php

namespace app\common\model;

use app\common\support\AndyModel;

class GeneratorColumn extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'generator_column',
            'isSoftDelete' => false,
            'searchable' => [
                'column_name' => 'like',
                'column_comment' => 'like',
                'column_type' => '=',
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

    /**
     * JSON字段自动序列化/反序列化
     */
    protected $json = ['form_component_props', 'validation_rules'];
    protected $jsonAssoc = true;
}
