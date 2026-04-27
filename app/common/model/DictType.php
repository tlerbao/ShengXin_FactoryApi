<?php

namespace app\common\model;

use app\common\model\DictData;
use app\common\support\AndyModel;
use app\admin\entity\system\DictData as DictDataEntity;

class DictType extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'dict_type',
            'isPaginate' => false,
            'searchable' => [
                'name' => 'like',
                'code' => 'like'
            ],
        ];
    }

    /**
     * 写入后事件处理（包括新增和更新）
     * 自动刷新字典缓存
     *
     * @param DictType $model 当前模型实例
     * @return void
     */
    public static function onAfterWrite($model)
    {
        // 刷新字典缓存
        DictDataEntity::refreshAllCache();
    }

    /**
     * 更新后事件处理
     * 当字典类型代码发生变化时，同步更新关联的字典数据
     *
     * @param DictType $model 当前模型实例
     * @return void
     */
    public static function onAfterUpdate($model)
    {
        $changeData = $model->getChangedData();
        if (isset($changeData['code']) && $changeData['code'] !== $model->getOrigin('code')) {
            DictDataEntity::where('type_id', $model->id)->update(['code' => $changeData['code']]);
        }
    }

    /**
     * 删除后事件处理
     * 当字典类型被删除时，刷新字典缓存
     *
     * @param DictType $model 当前模型实例
     * @return void
     */
    public static function onAfterDelete($model)
    {
        // 刷新字典缓存
        DictDataEntity::refreshAllCache();
    }
}
