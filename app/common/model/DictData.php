<?php

namespace app\common\model;

use app\admin\entity\system\DictData as DictDataEntity;
use app\common\support\AndyModel;

class DictData extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'dict_data',
            'field' => ['id', 'type_id', 'label', 'key', 'value', 'code', 'sort', 'status', 'remark', 'tag_type', 'tag_effect', 'tag_color', 'created_at', 'updated_at', 'deleted_at', 'creator_id'],
            'sortField' => 'sort',      // 默认排序字段
            'sortDesc' => false,
            'searchable' => [
                'code' => 'like'
            ],
        ];
    }

    /**
     * 写入后事件处理（包括新增和更新）
     * 自动刷新字典缓存
     *
     * @param DictData $model 当前模型实例
     * @return void
     */
    public static function onAfterWrite($model)
    {
        // 刷新所有字典缓存
        DictDataEntity::refreshAllCache();
    }

    /**
     * 删除后事件处理
     * 自动刷新字典缓存
     *
     * @param DictData $model 当前模型实例
     * @return void
     */
    public static function onAfterDelete($model)
    {
        // 刷新所有字典缓存
        DictDataEntity::refreshAllCache();
    }

    /**
     * 恢复后事件处理（软删除恢复）
     * 自动刷新字典缓存
     *
     * @param DictData $model 当前模型实例
     * @return void
     */
    public static function onAfterRestore($model)
    {
        // 刷新所有字典缓存
        DictDataEntity::refreshAllCache();
    }
}
