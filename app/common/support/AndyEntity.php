<?php

namespace app\common\support;

use think\Entity;

/**
 * Class AndyEntity
 * @package app\common\support
 * @mixin \think\Model
 * @mixin \think\Db
 * @mixin \app\common\support\AndyModel
 * @mixin \app\common\support\model\WithEvents
 * @mixin \app\common\support\model\ScopeTrait
 * @mixin \app\common\support\model\BaseOperateTrait
 * @mixin \app\common\support\model\WithAttributes
 * @mixin \app\common\support\model\RewriteTrait
 */
abstract class AndyEntity extends Entity
{

    protected function getOptions(): array
    {
        // 获取当前类名，例如 Brand
        $className = basename(str_replace('\\', '/', get_class($this)));

        // 自动构建模型类名
        $modelClass = "\\app\\common\\model\\{$className}";

        return [
            ...parent::getOptions(),
            // 升级后这里要改的 modelClass
            'modelClass' => $modelClass,
        ];
    }

    /**
     * 递归获取所有子数据ID
     * 通用方法，适用于所有具有树形结构的实体
     * 
     * @param array $ids 父级ID数组
     * @param bool $includeSelf 是否包含自身，默认false
     * @param string|null $parentIdColumn 父ID字段名，默认使用配置中的parentIdColumn
     * @return array 所有子数据ID数组
     */
    public function getAllChildren(array $ids, bool $includeSelf = false, ?string $parentIdColumn = null): array
    {
        if (empty($ids)) {
            return [];
        }

        $allChildren = [];

        // 如果包含自身，先添加父级ID
        if ($includeSelf) {
            $allChildren = $ids;
        }

        // 获取父ID字段名，优先使用传入的参数，否则使用配置中的默认值
        $parentIdField = $parentIdColumn ?: $this->getParentIdColumn();

        // 查找直接子级
        $children = $this->whereIn($parentIdField, $ids)->column('id');

        if (!empty($children)) {
            $allChildren = array_merge($allChildren, $children);
            // 递归查找子级的子级
            $allChildren = array_merge($allChildren, $this->getAllChildren($children, false, $parentIdColumn));
        }

        // 去重，防止环形结构导致重复
        return array_unique($allChildren);
    }

    /**
     * 递归获取所有父级数据ID
     * 通用方法，适用于所有具有树形结构的实体
     * 
     * @param array $ids 子级ID数组
     * @param bool $includeSelf 是否包含自身，默认false
     * @param string|null $parentIdColumn 父ID字段名，默认使用配置中的parentIdColumn
     * @return array 所有父级数据ID数组
     */
    public function getAllParents(array $ids, bool $includeSelf = false, ?string $parentIdColumn = null): array
    {
        if (empty($ids)) {
            return [];
        }

        $allParents = [];

        // 如果包含自身，先添加子级ID
        if ($includeSelf) {
            $allParents = $ids;
        }

        // 获取父ID字段名，优先使用传入的参数，否则使用配置中的默认值
        $parentIdField = $parentIdColumn ?: $this->getParentIdColumn();

        // 查找直接父级
        $parents = $this->whereIn('id', $ids)->column($parentIdField);
        $parents = array_filter($parents, function ($parentId) {
            return $parentId > 0; // 过滤掉根节点（parent_id = 0）
        });

        if (!empty($parents)) {
            $allParents = array_merge($allParents, $parents);
            // 递归查找父级的父级
            $allParents = array_merge($allParents, $this->getAllParents($parents, false, $parentIdColumn));
        }

        // 去重，防止环形结构导致重复
        return array_unique($allParents);
    }
}
