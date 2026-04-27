<?php

declare(strict_types=1);

namespace app\common\support\relation;

/**
 * 关联处理器抽象基类
 */
abstract class RelationProcessor
{
    /**
     * 处理关联数据
     *
     * @param mixed $relationObj 关联对象
     * @param array $relationData 关联数据
     * @param string $operation 操作类型：create|update|delete
     * @return void
     */
    abstract public function process($relationObj, array $relationData, string $operation): void;

    /**
     * 检查是否为多维数组（多条记录）
     *
     * @param array $data
     * @return bool
     */
    protected function isMultiDimensional(array $data): bool
    {
        return isset($data[0]) && is_array($data[0]);
    }

    /**
     * 记录处理日志
     *
     * @param string $operation
     * @param string $relationType
     * @param array $data
     * @return void
     */
    protected function log(string $operation, string $relationType, array $data): void
    {
        if (config('app.debug')) {
            error_log("Relation {$operation} for {$relationType}: " . json_encode($data, JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * 过滤关联数据并自动填充creator_id
     *
     * @param mixed $relationObj
     * @param array $relationData
     * @return array
     */
    protected function filterRelationData($relationObj, array $relationData): array
    {
        // 获取关联模型实例
        $model = $relationObj->getModel();

        if ($this->isMultiDimensional($relationData)) {
            // 多维数组，处理每一项
            return array_map(function ($item) use ($model) {
                return $this->applyFilterToItem($model, $item);
            }, $relationData);
        } else {
            // 单项数据
            return $this->applyFilterToItem($model, $relationData);
        }
    }

    /**
     * 对单项数据应用过滤和填充逻辑
     *
     * @param mixed $model
     * @param array $item
     * @return array
     */
    protected function applyFilterToItem($model, array $item): array
    {
        // 获取模型的字段配置
        $fillable = method_exists($model, 'getField') ? $model->getField() : [];

        // 如果模型支持自动填充creator_id
        if (
            method_exists($model, 'getOption') &&
            $model->getOption('isFillCreatorId') &&
            in_array('creator_id', $fillable) &&
            !isset($item['creator_id'])
        ) {
            // 获取当前用户ID
            $userId = request()->user->id ?? 0;
            if ($userId) {
                $item['creator_id'] = $userId;
            }
        }

        // 过滤不在允许字段中的数据
        if (!empty($fillable)) {
            foreach (array_keys($item) as $key) {
                if (!in_array($key, $fillable)) {
                    unset($item[$key]);
                }
            }
        }

        return $item;
    }
}
