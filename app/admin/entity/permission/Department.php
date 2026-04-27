<?php

namespace app\admin\entity\permission;

use app\common\support\AndyEntity;
use app\common\model\Department as DepartmentModel;

class Department extends AndyEntity
{
    /**
     * 获取组织架构树（优化版）
     * 使用模型关联关系，避免N+1查询问题
     * 
     * @param bool $includeUsers 是否包含用户
     * @return array
     */
    public function getOrgTree(bool $includeUsers = true): array
    {
        // 使用预加载优化查询
        $query = (new DepartmentModel())
            ->where('status', 1)
            ->order('sort', 'asc');

        if ($includeUsers) {
            // 预加载用户关联，包括用户的岗位信息
            $query->with(['users' => function ($q) {
                $q->where('status', 1)
                    ->with(['jobs' => function ($jq) {
                        $jq->where('status', 1);
                    }]);
            }]);
        }

        // 使用toTree方法构建树形结构
        $departments = $query->select()->toTree();

        // 格式化为前端需要的结构
        return $this->formatTreeNodes($departments, $includeUsers);
    }

    /**
     * 格式化树节点，统一字段名
     * @param array $tree
     * @param bool $includeUsers
     * @return array
     */
    private function formatTreeNodes(array $tree, bool $includeUsers = true): array
    {
        $result = [];

        foreach ($tree as $dept) {
            // 构建部门节点
            $node = [
                'id' => $dept['id'],
                'name' => $dept['department_name'],
                'type' => 'department',
                'unique_id' => 'dept_' . $dept['id'],
                'children' => []
            ];

            // 递归处理子部门
            if (!empty($dept['children'])) {
                // 子部门递归
                $childDepts = $this->formatTreeNodes($dept['children'], $includeUsers);
                $node['children'] = array_merge($node['children'], $childDepts);
            }

            // 处理部门下的用户
            if ($includeUsers && !empty($dept['users'])) {
                foreach ($dept['users'] as $user) {
                    $node['children'][] = $this->formatUser($user);
                }
            }

            $result[] = $node;
        }

        return $result;
    }

    /**
     * 格式化用户数据
     * 
     * @param array $user 用户数据
     * @return array
     */
    private function formatUser(array $user): array
    {
        // 获取岗位名称
        $positions = [];
        if (!empty($user['jobs'])) {
            $positions = array_column($user['jobs'], 'job_name');
        }

        return [
            'id' => $user['id'],
            'name' => $user['fullname'] ?: $user['username'],
            'type' => 'user',
            'unique_id' => 'user_' . $user['id'],
            'position' => implode('、', $positions),
            'phone' => $user['mobile'],
            'email' => $user['email'],
            'avatar' => $user['avatar'],
            'gender' => $user['gender'] ?? null,
            'children' => []
        ];
    }

    /**
     * 批量更新树形结构排序
     * @param array $sortData
     * @return bool
     */
    public function batchUpdateSort(array $sortData): bool
    {
        return $this->transaction(function () use ($sortData) {
            foreach ($sortData as $item) {
                if (!isset($item['id']) || !isset($item['sort'])) {
                    continue;
                }

                // 更新每个节点的排序值
                $this->where('id', $item['id'])->update([
                    'sort' => $item['sort']
                ]);
            }
            return true;
        });
    }
}
