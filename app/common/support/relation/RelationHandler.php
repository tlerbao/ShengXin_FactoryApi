<?php

declare(strict_types=1);

namespace app\common\support\relation;

use think\Model;
use think\Entity;

/**
 * 关联数据处理器
 */
class RelationHandler
{
    /**
     * 处理关联数据
     *
     * @param Model|Entity $model
     * @param string $relation
     * @param array $relationData
     * @param string $operation create|update|delete
     * @return void
     */
    public function handle($model, string $relation, array $relationData, string $operation): void
    {
        try {
            $relationObj = $model->{$relation}();
            $processor = $this->getProcessor($relationObj);
            $processor->process($relationObj, $relationData, $operation);
        } catch (\Exception $e) {
            // 记录错误但不中断流程
            error_log("Error handling relation data for {$relation}: " . $e->getMessage());
        }
    }

    /**
     * 根据关联类型获取对应的处理器
     *
     * @param mixed $relationObj
     * @return RelationProcessor
     */
    private function getProcessor($relationObj): RelationProcessor
    {
        $relationType = get_class($relationObj);

        return match($relationType) {
            \think\model\relation\HasOne::class,
            \think\model\relation\BelongsTo::class => new OneToOneProcessor(),
            
            \think\model\relation\HasMany::class => new OneToManyProcessor(),
            
            \think\model\relation\BelongsToMany::class => new ManyToManyProcessor(),
            
            default => throw new \InvalidArgumentException("Unsupported relation type: {$relationType}")
        };
    }
}
