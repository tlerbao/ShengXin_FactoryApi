<?php

declare(strict_types=1);

namespace app\common\support\model;

use app\common\model\User;
use app\common\support\AndyDataScope;

trait DataRangScopeTrait
{
    /**
     * 数据权限链式调用方法
     * 使用方式：
     * - $query->dataRange() // 使用当前用户权限
     * - $query->dataRange(null, null, 'user_id') // 指定用户字段
     * - $query->dataRange($specificUser, null, 'creator_id') // 指定用户和字段
     * - $query->dataRange(null, $roleIds, 'creator_id') // 指定角色ID数组
     *
     * @param User|null $user 指定用户，为空则使用当前用户
     * @param array|null $roleIds 指定角色ID数组，为空则使用用户的所有角色
     * @param string $userField 用户字段名，默认为 creator_id
     * @return $this
     */
    public function dataRange(?User $user = null, ?array $roleIds = null, string $userField = 'creator_id')
    {
        // 获取请求参数中的数据权限筛选条件
        $params = request()->param('data_range');

        // 初始化筛选参数
        $filterParams = [
            'dept_ids' => [],
            'user_ids' => [],
            'self_only' => false
        ];

        if ($params && is_array($params)) {
            $filterParams = [
                'dept_ids' => $params['departments'] ?? [],
                'user_ids' => $params['users'] ?? [],
                'self_only' => (int)($params['selfOnly'] ?? 0) === 1  // 0=否，1=是
            ];
        }

        // 使用 DataScope 应用数据权限
        $dataScope = AndyDataScope::for($this)
            ->userField($userField)
            ->filter($filterParams);

        // 如果指定了用户，使用指定用户
        if ($user) {
            $dataScope->user($user);
        }

        // 如果指定了角色ID，使用指定角色
        if ($roleIds) {
            $dataScope->roles($roleIds);
        }

        return $dataScope->apply();
    }

    /**
     * 按指定用户应用数据权限
     *
     * @param User $user 指定用户
     * @param string $userField 用户字段名，默认为 creator_id
     * @return $this
     */
    public function dataRangeForUser(User $user, string $userField = 'creator_id')
    {
        return $this->dataRange($user, null, $userField);
    }

    /**
     * 按指定角色ID数组应用数据权限
     *
     * @param array $roleIds 角色ID数组
     * @param string $userField 用户字段名，默认为 creator_id
     * @return $this
     */
    public function dataRangeForRole(array $roleIds, string $userField = 'creator_id')
    {
        return $this->dataRange(null, $roleIds, $userField);
    }
}
