<?php

declare(strict_types=1);

namespace app\common\support\relation;

/**
 * 一对多关联处理器 (hasMany)
 */
class OneToManyProcessor extends RelationProcessor
{
    /**
     * 处理一对多关联数据
     *
     * @param \think\model\relation\HasMany $relationObj
     * @param array $relationData
     * @param string $operation
     * @return void
     */
    public function process($relationObj, array $relationData, string $operation): void
    {
        $this->log($operation, 'OneToMany', $relationData);

        switch ($operation) {
            case 'create':
                $this->handleCreate($relationObj, $relationData);
                break;

            case 'update':
                $this->handleUpdate($relationObj, $relationData);
                break;

            case 'delete':
                $this->handleDelete($relationObj);
                break;
        }
    }

    /**
     * 处理创建操作
     *
     * @param mixed $relationObj
     * @param array $relationData
     * @return void
     */
    private function handleCreate($relationObj, array $relationData): void
    {
        if (empty($relationData)) {
            return;
        }

        // 过滤并填充数据
        $filteredData = $this->filterRelationData($relationObj, $relationData);

        if ($this->isMultiDimensional($filteredData)) {
            $relationObj->saveAll($filteredData);
        } else {
            $relationObj->save($filteredData);
        }
    }

    /**
     * 处理更新操作
     *
     * @param mixed $relationObj
     * @param array $relationData
     * @return void
     */
    private function handleUpdate($relationObj, array $relationData): void
    {
        if (!empty($relationData)) {
            $this->syncRelationData($relationObj, $relationData);
        } else {
            // 如果没有数据，删除所有关联记录
            $relationObj->delete();
        }
    }

    /**
     * 处理删除操作
     *
     * @param mixed $relationObj
     * @return void
     */
    private function handleDelete($relationObj): void
    {
        $relationObj->delete();
    }

    /**
     * 智能同步一对多关联数据
     *
     * @param mixed $relationObj
     * @param array $relationData
     * @return void
     */
    private function syncRelationData($relationObj, array $relationData): void
    {
        // 获取当前所有关联记录的ID
        $existingIds = $relationObj->column('id');
        $submittedIds = [];

        // 分类处理数据
        foreach ($relationData as $item) {
            if (isset($item['id']) && $item['id']) {
                // 有ID的是更新数据
                $submittedIds[] = $item['id'];
            }
        }

        // 找出需要删除的ID（存在于数据库但不在提交数据中）
        $deleteIds = array_diff($existingIds, $submittedIds);

        // 执行删除操作
        if (!empty($deleteIds)) {
            $data = $relationObj->whereIn('id', $deleteIds)->select();
            foreach ($data as $item) {
                $item->delete();
            }
        }

        // 执行新增操作
        if (!empty($relationData)) {
            // 过滤并填充数据
            $filteredData = $this->filterRelationData($relationObj, $relationData);
            $relationObj->saveAll($filteredData);
        }
    }
}
