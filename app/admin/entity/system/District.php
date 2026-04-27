<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;
use think\facade\Cache;

class District extends AndyEntity
{
    // 缓存时间（秒）
    protected const CACHE_TTL = 600;
    protected const CACHE_PREFIX_CHILDREN = 'district:children:';

    /**
     * 获取指定父级的子级列表，默认返回省级
     *
     * @param int $parentId 父级ID，默认 0
     * @return array
     */
    public function getChildrenList(int $parentId = 0): array
    {
        $parentId = max(0, $parentId);
        $cacheKey = self::CACHE_PREFIX_CHILDREN . $parentId;

        return Cache::remember($cacheKey, function () use ($parentId) {
            $children = $this->where('parent_id', $parentId)
                ->order('order', 'asc')
                ->field(['id', 'name', 'parent_id', 'code', 'area_code', 'suffix', 'level', 'is_leaf', 'path_ids'])
                ->select()
                ->toArray();

            if (empty($children)) {
                return [];
            }

            return array_map(function (array $item) {
                $level = (int)($item['level'] ?? 0);
                if ($level <= 0 && !empty($item['path_ids'])) {
                    $level = count($this->splitPathIds($item['path_ids']));
                }

                return [
                    'id' => (int)$item['id'],
                    'name' => $item['name'],
                    'label' => $item['name'] . ($item['suffix'] ?? ''),
                    'parent_id' => (int)$item['parent_id'],
                    'code' => $item['code'],
                    'area_code' => $item['area_code'],
                    'level' => $level > 0 ? $level : 1,
                    'is_leaf' => !empty($item['is_leaf']),
                ];
            }, $children);
        }, self::CACHE_TTL);
    }

    /**
     * 根据末级ID获取从省到末级的路径，用于前端回显
     *
     * @param int $id 末级ID
     * @return array
     */
    public function getPath(int $id): array
    {
        if ($id <= 0) {
            return [];
        }

        $current = $this->where('id', $id)
            ->field(['id', 'name', 'parent_id', 'code', 'area_code', 'suffix', 'level', 'is_leaf', 'path_ids'])
            ->find();

        if (empty($current)) {
            return [];
        }

        $current = $current->toArray();
        $ids = $this->splitPathIds((string)($current['path_ids'] ?? ''));
        if (empty($ids)) {
            $ids = [(int)$current['id']];
        }

        $pathNodes = $this->whereIn('id', $ids)
            ->field(['id', 'name', 'parent_id', 'code', 'area_code', 'suffix', 'level', 'is_leaf', 'path_ids'])
            ->orderRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->select()
            ->toArray();

        return array_map(function (array $item) {
            $level = (int)($item['level'] ?? 0);
            if ($level <= 0 && !empty($item['path_ids'])) {
                $level = count($this->splitPathIds($item['path_ids']));
            }

            return [
                'id' => (int)$item['id'],
                'name' => $item['name'],
                'label' => $item['name'] . ($item['suffix'] ?? ''),
                'parent_id' => (int)$item['parent_id'],
                'code' => $item['code'],
                'area_code' => $item['area_code'],
                'level' => $level > 0 ? $level : 1,
                'is_leaf' => !empty($item['is_leaf']),
            ];
        }, $pathNodes);
    }

    protected function splitPathIds(string $path): array
    {
        return array_values(array_filter(array_map('intval', explode('/', $path)), fn ($val) => $val > 0));
    }

    /**
     * 清除指定父级的子节点缓存
     *
     * @param int $parentId
     * @return bool
     */
    public function clearChildrenCache(int $parentId = 0): bool
    {
        return Cache::delete(self::CACHE_PREFIX_CHILDREN . max(0, $parentId));
    }
}
