<?php

declare(strict_types=1);

namespace app\common\support\relation;

/**
 * 关联处理策略接口
 */
interface RelationStrategy
{
    /**
     * 判断是否支持指定的关联类型
     *
     * @param string $relationType 关联类型的完整类名
     * @return bool
     */
    public function supports(string $relationType): bool;

    /**
     * 处理关联数据
     *
     * @param mixed $relationObj 关联对象
     * @param array $relationData 关联数据
     * @param string $operation 操作类型：create|update|delete
     * @return void
     */
    public function handle($relationObj, array $relationData, string $operation): void;

    /**
     * 获取策略名称（用于调试和日志）
     *
     * @return string
     */
    public function getName(): string;
}
