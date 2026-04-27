<?php

declare(strict_types=1);

namespace app\common\support;

use app\common\enums\DataRangeTypeEnum;
use app\common\model\User;
use app\common\model\UserDepartment;
use app\admin\service\DepartmentService;
use think\db\Query;
use think\Model;

/**
 * 数据权限核心类 - 极简版
 */
class AndyDataScope
{

    protected Query $query;
    protected $user = null;
    protected string $userField = 'creator_id';
    protected array $filterParams = [];
    protected ?array $roleIds = null;

    public function __construct(Model|Query $modelOrQuery)
    {
        // 如果传入的是 Model，转换为 Query
        $this->query = $modelOrQuery instanceof Model
            ? $modelOrQuery->db()
            : $modelOrQuery;
    }

    public static function for(Model|Query $modelOrQuery): self
    {
        return new self($modelOrQuery);
    }

    public function user($user): self
    {
        $this->user = $user;
        return $this;
    }

    public function userField(string $field): self
    {
        $this->userField = $field;
        return $this;
    }

    public function filter(array $params): self
    {
        $this->filterParams = $params;
        return $this;
    }

    public function roles(?array $roleIds): self
    {
        $this->roleIds = $roleIds;
        return $this;
    }

    /**
     * 应用数据权限 - 支持权限合并
     */
    public function apply(): Query
    {
        $user = $this->user ?: request()->user ?? null;

        if (!$user) {
            return $this->query->whereRaw('1 = 0');
        }

        // 超级管理员特殊处理
        if ($user->isSuperAdmin()) {
            return $this->applyFullDataFilter($user);
        }

        // 获取用户所有角色的权限类型
        $roles = $this->roleIds
            ? $user->getRoles()->where('status', 1)->whereIn('id', $this->roleIds)
            : $user->getRoles()->where('status', 1);

        if ($roles->isEmpty()) {
            return $this->query->where($this->userField, $user->id);
        }

        $dataRanges = $roles->column('data_range');

        // 如果有全部权限，直接返回全部
        if (in_array(DataRangeTypeEnum::ALL->value, $dataRanges)) {
            return $this->applyFullDataFilter($user);
        }

        // 合并所有权限
        return $this->applyMergedScope($user, $roles);
    }

    /**
     * 应用合并权限
     */
    private function applyMergedScope($user, $roles): Query
    {
        // 如果只查看自己的数据，直接返回
        if ($this->filterParams['self_only'] ?? false) {
            return $this->query->where($this->userField, $user->id);
        }

        $userIds = [$user->id]; // 至少包含用户自己

        foreach ($roles as $role) {
            switch ($role->data_range) {
                case DataRangeTypeEnum::DEPARTMENT_DOWN->value:
                    // 部门及以下权限
                    $userDeptIds = $user->getDepartments()->column('id');
                    if ($userDeptIds) {
                        $deptService = new DepartmentService();
                        $accessibleDeptIds = [];
                        foreach ($userDeptIds as $deptId) {
                            $accessibleDeptIds = array_merge($accessibleDeptIds, $deptService->getDepartmentWithChildrenIds($deptId));
                        }
                        if ($accessibleDeptIds) {
                            $userIds = array_merge($userIds, $this->getUserIdsByDepartments($accessibleDeptIds));
                        }
                    }
                    break;

                case DataRangeTypeEnum::DEPARTMENT->value:
                    // 部门权限
                    $userDeptIds = $user->getDepartments()->column('id');
                    if ($userDeptIds) {
                        $userIds = array_merge($userIds, $this->getUserIdsByDepartments($userDeptIds));
                    }
                    break;

                case DataRangeTypeEnum::CUSTOM->value:
                    // 自定义权限
                    $deptIds = $role->getDepartments()->column('id');
                    if ($deptIds) {
                        $userIds = array_merge($userIds, $this->getUserIdsByDepartments($deptIds));
                    }
                    break;

                case DataRangeTypeEnum::SELF->value:
                    // 仅本人权限（已经在 $userIds 中包含了）
                    break;
            }
        }

        return $this->applyUserFilter(array_unique($userIds));
    }

    /**
     * 全数据权限筛选（超级管理员或拥有全部权限的用户）
     */
    private function applyFullDataFilter($user): Query
    {
        // * 如果指定只看自己的数据，直接返回自己的数据
        if ($this->filterParams['self_only'] ?? false) {
            return $this->query->where($this->userField, $user->id);
        }

        if ($userIds = $this->filterParams['user_ids'] ?? []) {
            return $this->query->whereIn($this->userField, $userIds);
        }

        if ($deptIds = $this->filterParams['dept_ids'] ?? []) {
            $userIds = $this->getUserIdsByDepartments($deptIds);
            // * 即使部门下没有用户，也应该返回空结果而不是所有数据
            if (empty($userIds)) {
                return $this->query->whereRaw('1 = 0');
            }
            return $this->query->whereIn($this->userField, $userIds);
        }

        return $this->query;
    }


    /**
     * 应用用户筛选
     */
    private function applyUserFilter(array $userIds): Query
    {
        // 前端筛选条件
        if ($filterUserIds = $this->filterParams['user_ids'] ?? []) {
            $userIds = array_intersect($userIds, $filterUserIds);
        }

        if ($filterDeptIds = $this->filterParams['dept_ids'] ?? []) {
            $deptUserIds = $this->getUserIdsByDepartments($filterDeptIds);
            $userIds = array_intersect($userIds, $deptUserIds);
        }

        if (empty($userIds)) {
            return $this->query->whereRaw('1 = 0');
        }

        return $this->query->whereIn($this->userField, $userIds);
    }


    /**
     * 根据部门获取用户ID
     */
    private function getUserIdsByDepartments(array $departmentIds): array
    {
        if (empty($departmentIds)) {
            return [];
        }

        return UserDepartment::whereIn('department_id', $departmentIds)
            ->group('user_id')
            ->column('user_id');
    }
}
