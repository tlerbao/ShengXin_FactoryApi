<?php

namespace app\common\model\traits;

use app\common\model\Department;

/**
 * 角色-部门关联 Trait
 * 
 * 提供角色与部门多对多关联的方法集合
 */
trait RoleDepartmentTrait
{
    /**
     * 定义与部门模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function departments()
    {
        return $this->belongsToMany(Department::class, 'role_department', 'department_id', 'role_id');
    }

    /**
     * 获取角色关联的所有部门
     * 
     * @return \think\Collection 部门集合
     */
    public function getDepartments()
    {
        return $this->departments()->select();
    }

    /**
     * 为角色分配部门
     * 
     * @param array $departments 部门ID数组
     * @param array $extra 中间表额外数据
     * @return boolean 是否成功
     */
    public function attachDepartments(array $departments, array $extra = [])
    {
        if (empty($departments)) {
            return true;
        }

        sort($departments);

        return $this->departments()->attach($departments, $extra);
    }

    /**
     * 移除角色部门关联
     * 
     * @param array $departments 要移除的部门ID数组，为空时移除所有部门
     * @return integer 影响行数
     */
    public function detachDepartments(array $departments = []): int
    {
        if (empty($departments)) {
            return $this->departments()->detach();
        }

        return $this->departments()->detach($departments);
    }

    /**
     * 同步角色部门关系（移除旧关联，建立新关联）
     * 
     * @param array $departments 部门ID数组
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncDepartments(array $departments, bool $detaching = true)
    {
        return $this->departments()->sync($departments, $detaching);
    }

    /**
     * 检查角色是否关联指定部门
     *
     * @param int|array $departmentId 部门ID或部门ID数组
     * @param bool $requireAll 是否要求角色关联所有指定部门
     * @return bool
     */
    public function hasDepartment($departmentId, bool $requireAll = false): bool
    {
        $roleDepartments = $this->getDepartments()->column('id');

        if (is_array($departmentId)) {
            if ($requireAll) {
                return empty(array_diff($departmentId, $roleDepartments));
            }
            return !empty(array_intersect($departmentId, $roleDepartments));
        }

        return in_array($departmentId, $roleDepartments);
    }

    /**
     * 检查角色是否有任意部门关联
     *
     * @return bool
     */
    public function hasAnyDepartment(): bool
    {
        return $this->departments()->count() > 0;
    }

    /**
     * 获取角色关联的所有部门标识符
     *
     * @return array 部门标识符数组
     */
    public function getDepartmentIdentifiers(): array
    {
        return $this->getDepartments()->column('identify');
    }
}
