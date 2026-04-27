<?php

namespace app\common\model\traits;

use app\common\model\Department;
use think\facade\Db;

/**
 * 用户-部门关联 Trait
 * 
 * 提供用户与部门多对多关联的方法集合
 */
trait UserDepartmentTrait
{
    /**
     * 定义与部门模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function departments()
    {
        return $this->belongsToMany(Department::class, 'user_department', 'department_id', 'user_id');
    }

    /**
     * 定义与主部门的一对一关联
     * 
     * @return \think\model\relation\BelongsTo
     */
    public function mainDepartment()
    {
        return $this->belongsTo(Department::class, 'main_department_id');
    }

    /**
     * 获取用户所有部门
     * 
     * @return \think\Collection 部门集合
     */
    public function getDepartments()
    {
        return $this->departments()->select();
    }

    /**
     * 为用户分配部门
     * 
     * @param array $departments 部门ID数组
     * @param int|null $mainDepartmentId 主部门ID
     * @return boolean 是否成功
     */
    public function attachDepartments(array $departments, ?int $mainDepartmentId = null)
    {
        if (empty($departments)) {
            return true;
        }

        // 确保主部门在部门列表中
        if ($mainDepartmentId !== null && !in_array($mainDepartmentId, $departments)) {
            $departments[] = $mainDepartmentId;
        }

        sort($departments);

        // 先建立部门关联
        $result = $this->departments()->attach($departments);

        // 如果指定了主部门，更新user表
        if ($mainDepartmentId !== null) {
            $this->save(['main_department_id' => $mainDepartmentId]);
        }

        return $result;
    }

    /**
     * 移除用户部门
     * 
     * @param array $departments 要移除的部门ID数组，为空时移除所有部门
     * @return integer 影响行数
     */
    public function detachDepartments(array $departments = []): int
    {
        $mainDeptId = $this->main_department_id;

        // 检查是否要移除主部门
        $removeMainDept = empty($departments) ||
            ($mainDeptId && in_array($mainDeptId, $departments));

        // 移除部门关联
        $result = empty($departments) ?
            $this->departments()->detach() :
            $this->departments()->detach($departments);

        // 如果主部门被移除，清空user表中的main_department_id
        if ($removeMainDept && $mainDeptId) {
            $this->save(['main_department_id' => null]);
        }

        return $result;
    }

    /**
     * 同步用户部门关系（移除旧关联，建立新关联）
     * 
     * @param array $departments 部门ID数组
     * @param int|null $mainDepartmentId 主部门ID
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncDepartments(array $departments, ?int $mainDepartmentId = null, bool $detaching = true)
    {
        // 确保主部门在部门列表中
        if ($mainDepartmentId !== null && !in_array($mainDepartmentId, $departments)) {
            $departments[] = $mainDepartmentId;
        }

        // 同步部门关联
        $result = $this->departments()->sync($departments, $detaching);

        // 处理主部门
        if ($mainDepartmentId !== null) {
            $this->save(['main_department_id' => $mainDepartmentId]);
        } else if ($detaching || empty($departments)) {
            // 如果没有指定主部门，且移除了旧关联或列表为空，清空主部门
            $this->save(['main_department_id' => null]);
        }

        return $result;
    }

    /**
     * 设置用户主部门
     *
     * @param int $departmentId 部门ID
     * @param bool $attachIfNotExists 如果部门未关联，是否自动建立关联
     * @return bool
     */
    public function setMainDepartment(int $departmentId, bool $attachIfNotExists = true): bool
    {
        // 检查部门是否已关联
        if (!$this->hasDepartment($departmentId) && $attachIfNotExists) {
            // 建立关联
            $this->departments()->attach($departmentId);
        }

        // 更新主部门
        return $this->save(['main_department_id' => $departmentId]);
    }

    /**
     * 获取用户主部门信息
     *
     * @return Department|null
     */
    public function getMainDepartment()
    {
        return $this->mainDepartment()->find();
    }

    /**
     * 获取用户主部门ID
     * 
     * @return int|null 主部门ID或null
     */
    public function getMainDepartmentId()
    {
        return $this->main_department_id;
    }

    /**
     * 检查用户是否属于指定部门
     *
     * @param int|array $departmentId 部门ID或部门ID数组
     * @param bool $requireAll 是否要求用户属于所有指定部门
     * @return bool
     */
    public function hasDepartment($departmentId, bool $requireAll = false): bool
    {
        $userDepartments = $this->getDepartments()->column('id');

        if (is_array($departmentId)) {
            if ($requireAll) {
                return empty(array_diff($departmentId, $userDepartments));
            }
            return !empty(array_intersect($departmentId, $userDepartments));
        }

        return in_array($departmentId, $userDepartments);
    }

    /**
     * 检查用户是否指定部门的主部门
     *
     * @param int $departmentId 部门ID
     * @return bool
     */
    public function isMainDepartment(int $departmentId): bool
    {
        return $this->main_department_id === $departmentId;
    }
}
