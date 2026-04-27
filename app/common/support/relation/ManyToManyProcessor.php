<?php

declare(strict_types=1);

namespace app\common\support\relation;

/**
 * 多对多关联处理器 (belongsToMany)
 */
class ManyToManyProcessor extends RelationProcessor
{
    /**
     * 处理多对多关联数据
     *
     * @param \think\model\relation\BelongsToMany $relationObj
     * @param array $relationData
     * @param string $operation
     * @return void
     */
    public function process($relationObj, array $relationData, string $operation): void
    {
        $this->log($operation, 'ManyToMany', $relationData);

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

        if ($this->isMultiDimensional($relationData)) {
            // 多条记录，逐个处理
            foreach ($relationData as $item) {
                $relationObj->attach($item);
            }
        } else {
            // 单条记录或简单数据
            $relationObj->attach($relationData);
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
            // 使用 sync 方法替换所有关联
            $relationObj->sync($relationData);
        } else {
            // 如果数据为空，清除所有关联
            $relationObj->detach();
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
        $relationObj->detach();
    }
}
