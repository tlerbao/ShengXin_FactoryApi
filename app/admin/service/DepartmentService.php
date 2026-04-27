<?php

declare(strict_types=1);

namespace app\admin\service;

use app\common\model\Department;

class DepartmentService
{
    /**
     * 获取所有部门ID
     *
     * @return array
     */
    public function getAllDepartmentIds(): array
    {
        return Department::where('deleted_at', 0)
            ->where('status', 1)
            ->column('id');
    }

    /**
     * 获取部门及其所有子部门ID
     *
     * @param int $departmentId
     * @return array
     */
    public function getDepartmentWithChildrenIds(int $departmentId): array
    {
        $allIds = [$departmentId];
        $this->getChildrenIdsRecursive($departmentId, $allIds);
        return $allIds;
    }

    /**
     * 递归获取子部门ID
     *
     * @param int $parentId
     * @param array $allIds
     * @return void
     */
    private function getChildrenIdsRecursive(int $parentId, array &$allIds): void
    {
        $childrenIds = Department::where('parent_id', $parentId)
            ->where('deleted_at', 0)
            ->where('status', 1)
            ->column('id');

        if (!empty($childrenIds)) {
            $allIds = array_merge($allIds, $childrenIds);
            foreach ($childrenIds as $childId) {
                $this->getChildrenIdsRecursive($childId, $allIds);
            }
        }
    }

    /**
     * 获取部门的所有父级部门ID（包含自身）
     *
     * @param int $departmentId
     * @return array
     */
    public function getDepartmentParentIds(int $departmentId): array
    {
        $parentIds = [$departmentId];
        $department = Department::find($departmentId);

        while ($department && $department->parent_id) {
            $parentIds[] = $department->parent_id;
            $department = Department::find($department->parent_id);
        }

        return array_reverse($parentIds);
    }

    /**
     * 获取部门树结构
     *
     * @param array $departmentIds 限定的部门ID列表，为空则返回所有
     * @return array
     */
    public function getDepartmentTree(array $departmentIds = []): array
    {
        $query = Department::where('deleted_at', 0)
            ->where('status', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if (!empty($departmentIds)) {
            // 如果指定了部门ID，需要包含其所有父级和子级
            $allIds = [];
            foreach ($departmentIds as $deptId) {
                // 添加子部门
                $allIds = array_merge($allIds, $this->getDepartmentWithChildrenIds($deptId));
                // 添加父部门
                $allIds = array_merge($allIds, $this->getDepartmentParentIds($deptId));
            }
            $query->whereIn('id', array_unique($allIds));
        }

        $departments = $query->select()->toArray();

        return $this->buildTree($departments);
    }

    /**
     * 构建树形结构
     *
     * @param array $departments
     * @param int $parentId
     * @return array
     */
    private function buildTree(array $departments, int $parentId = 0): array
    {
        $tree = [];

        foreach ($departments as $department) {
            if ($department['parent_id'] == $parentId) {
                $children = $this->buildTree($departments, $department['id']);
                if (!empty($children)) {
                    $department['children'] = $children;
                }
                $tree[] = $department;
            }
        }

        return $tree;
    }

    /**
     * 判断部门是否是另一个部门的子部门
     *
     * @param int $childId
     * @param int $parentId
     * @return bool
     */
    public function isChildDepartment(int $childId, int $parentId): bool
    {
        if ($childId === $parentId) {
            return true;
        }

        $department = Department::find($childId);

        while ($department && $department->parent_id) {
            if ($department->parent_id === $parentId) {
                return true;
            }
            $department = Department::find($department->parent_id);
        }

        return false;
    }

    /**
     * 获取部门名称
     *
     * @param int $departmentId
     * @return string
     */
    public function getDepartmentName(int $departmentId): string
    {
        $department = Department::find($departmentId);
        return $department ? $department->department_name : '';
    }

    /**
     * 获取部门完整路径名称
     *
     * @param int $departmentId
     * @param string $separator
     * @return string
     */
    public function getDepartmentFullPath(int $departmentId, string $separator = ' / '): string
    {
        $parentIds = $this->getDepartmentParentIds($departmentId);
        $names = [];

        foreach ($parentIds as $id) {
            $name = $this->getDepartmentName($id);
            if ($name) {
                $names[] = $name;
            }
        }

        return implode($separator, $names);
    }
}
