<?php

namespace app\admin\entity\permission;

use app\common\support\AndyEntity;
use app\common\exceptions\FailedException;

class Permission extends AndyEntity
{

    /**
     * 创建权限
     * @param array $data
     * @return mixed
     */
    public function createPermission(array $data)
    {
        $parentId = $data['parent_id'] ?? 0;

        // 获取同级权限的最大排序值
        $lastSort = $this->where('parent_id', $parentId)->max('sort');

        // 设置新权限的排序值
        $data['sort'] = $lastSort + 10;

        return $this->storeBy($data);
    }

    /**
     * 获取权限列表
     * @return array
     */
    public function getPermissionList()
    {
        return $this->setBeforeGetList(function ($query) {
            return $query->with(['actions' => function ($query) {
                return $query->order('id', 'asc');
            }])->whereNotIn('type', ['action']);
        })->getList();
    }

    /**
     * 添加默认 Action
     * @param int $parentId
     * @param array $selectedActions 选中的操作列表，如果为空则创建所有默认操作
     * @return array|false
     */
    public function addDefaultActions($parentId, $selectedActions = []): mixed
    {
        return $this->transaction(function () use ($parentId, $selectedActions) {
            $parentMenu = $this->find($parentId);

            if (!$parentMenu || !$parentMenu->isMenu()) {
                throw new FailedException('菜单数据不存在或不是菜单类型');
            }

            $defaultActions = [
                'index'  => '列表',
                'save'   => '新增',
                'read'   => '读取',
                'update' => '更新',
                'delete' => '删除',
                'deletes' => '批量删除',
                'sort' => '排序',
                'enable' => '禁用/启用',
                'import' => '导入',
                'export' => '导出',
            ];

            if (empty($parentMenu->module) || empty($parentMenu->auth_code)) {
                throw new FailedException('菜单数据不完整，无法添加默认操作按钮(module 或 auth_code 为空)');
            }

            // 控制器命名空间
            $controllerNamespace = 'app\\admin\\controller\\';
            // 去掉 auth_code 中可能存在的 @action 后缀
            $authCode = str_contains($parentMenu->auth_code, '@')
                ? strstr($parentMenu->auth_code, '@', true)
                : $parentMenu->auth_code;
            $controller = $controllerNamespace . $parentMenu->module . '\\' . $authCode;

            $reflectClass = new \ReflectionClass($controller);
            $availableActions = [];
            foreach ($reflectClass->getMethods() as $method) {
                if ($method->isPublic() && ! $method->isConstructor()) {
                    $availableActions[] = $method->getName();
                }
            }

            // 如果指定了选中的操作，则只创建选中的操作
            $actionsToCreate = !empty($selectedActions) ? $selectedActions : $availableActions;

            foreach ($actionsToCreate as $action) {

                $permissionData = [
                    'parent_id' => $parentId,
                    'title' => $defaultActions[$action] ?? $action,
                    'meta' => ['title' => $defaultActions[$action] ?? $action],
                    'module' => $parentMenu->module,
                    'auth_code' => $authCode . '@' . $action,
                    'type' => 'action',
                    'sort' => 100,
                    'status' => 1,
                ];
                $this->create($permissionData);
            }
            return true;
        });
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
