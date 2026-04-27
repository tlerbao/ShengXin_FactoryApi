<?php

namespace app\common\model;

use app\common\support\AndyModel;

class Config extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'config',
            'isSoftDelete' => true,
            'isPaginate' => false,
            'defaultSoftDelete' => NULL,
            'searchable' => ['group' => '=', 'title' => 'like', 'key' => 'like'],
            'fields' => [
                'id',
                'group',
                'title',
                'key',
                'value',
                'component',
                'options',
                'placeholder',
                'props',
                'instance',
                'parent_key',
                'parent_value',
                'parent_condition',
                'is_system',
                'sort',
                'remark',
                'created_at',
                'updated_at',
            ],
        ];
    }

    /**
     * value字段JSON自动转换
     */
    public function setValueAttr($value)
    {
        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getValueAttr($value)
    {
        if (empty($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }

    /**
     * options字段JSON自动转换
     */
    public function setOptionsAttr($value)
    {
        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getOptionsAttr($value)
    {
        if (empty($value)) {
            return [];
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }

    /**
     * props字段JSON自动转换
     */
    public function setPropsAttr($value)
    {
        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getPropsAttr($value)
    {
        if (empty($value)) {
            return [];
        }

        $decoded = json_decode($value, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : [];
    }
}
