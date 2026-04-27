<?php

declare(strict_types=1);

namespace app\common\support\relation;

/**
 * 一对一关联处理器 (hasOne/belongsTo)
 */
class OneToOneProcessor extends RelationProcessor
{
    /**
     * 处理一对一关联数据
     *
     * @param \think\model\relation\HasOne|\think\model\relation\BelongsTo $relationObj
     * @param array $relationData
     * @param string $operation
     * @return void
     */
    public function process($relationObj, array $relationData, string $operation): void
    {
        $this->log($operation, 'OneToOne', $relationData);

        switch ($operation) {
            case 'create':
            case 'update':
                $this->handleSave($relationObj, $relationData);
                break;

            case 'delete':
                $this->handleDelete($relationObj);
                break;
        }
    }

    /**
     * 处理保存操作
     *
     * @param mixed $relationObj
     * @param array $relationData
     * @return void
     */
    private function handleSave($relationObj, array $relationData): void
    {
        if (!empty($relationData)) {
            // 过滤并填充数据
            $filteredData = $this->filterRelationData($relationObj, $relationData);
            $relationObj->save($filteredData);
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
}
