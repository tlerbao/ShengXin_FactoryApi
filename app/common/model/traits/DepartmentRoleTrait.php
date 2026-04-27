<?php

namespace app\common\model\traits;

use app\common\model\Role;

/**
 * 部门-角色关联 Trait
 * 
 * 提供部门与角色多对多关联的方法集合
 */
trait DepartmentRoleTrait
{
    /**
     * 定义与角色模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_department', 'role_id', 'department_id');
    }

    /**
     * 获取部门关联的所有角色
     * 
     * @return \think\Collection 角色集合
     */
    public function getRoles()
    {
        return $this->roles()->select();
    }

    /**
     * 为部门分配角色
     * 
     * @param array $roles 角色ID数组
     * @param array $extra 中间表额外数据
     * @return boolean 是否成功
     */
    public function attachRoles(array $roles, array $extra = [])
    {
        if (empty($roles)) {
            return true;
        }

        sort($roles);

        return $this->roles()->attach($roles, $extra);
    }

    /**
     * 移除部门角色关联
     * 
     * @param array $roles 要移除的角色ID数组，为空时移除所有角色
     * @return integer 影响行数
     */
    public function detachRoles(array $roles = []): int
    {
        if (empty($roles)) {
            return $this->roles()->detach();
        }

        return $this->roles()->detach($roles);
    }

    /**
     * 同步部门角色关系（移除旧关联，建立新关联）
     * 
     * @param array $roles 角色ID数组
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncRoles(array $roles, bool $detaching = true)
    {
        return $this->roles()->sync($roles, $detaching);
    }

    /**
     * 检查部门是否关联指定角色
     *
     * @param int|array $roleId 角色ID或角色ID数组
     * @param bool $requireAll 是否要求部门关联所有指定角色
     * @return bool
     */
    public function hasRole($roleId, bool $requireAll = false): bool
    {
        $departmentRoles = $this->getRoles()->column('id');

        if (is_array($roleId)) {
            if ($requireAll) {
                return empty(array_diff($roleId, $departmentRoles));
            }
            return !empty(array_intersect($roleId, $departmentRoles));
        }

        return in_array($roleId, $departmentRoles);
    }

    /**
     * 检查部门是否有任意角色关联
     *
     * @return bool
     */
    public function hasAnyRole(): bool
    {
        return $this->roles()->count() > 0;
    }

    /**
     * 获取部门关联的所有角色标识符
     *
     * @return array 角色标识符数组
     */
    public function getRoleIdentifiers(): array
    {
        return $this->getRoles()->column('identify');
    }
}
