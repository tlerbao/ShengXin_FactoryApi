<?php

namespace app\admin\service;

use app\admin\entity\permission\Permission as PermissionEntity;
use app\admin\entity\permission\User as UserEntity;
use app\common\model\User as UserModel;

/**
 * 权限菜单服务类
 * 
 * 提供权限菜单相关的业务逻辑处理
 */
class Permission
{
    /**
     * 获取所有有效状态的菜单树形结构
     * 
     * @return array 菜单树形结构
     */
    public function getActiveMenuTree(): array
    {
        $permission = new PermissionEntity();

        /** @var \app\common\support\AndyModelCollection $menus */
        // 获取有效菜单
        $menus = $permission
            ->where(['status' => 1])
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select();

        // 构建树形结构
        return $menus->toTree();
    }

    /**
     * 获取用户可访问的菜单列表
     * 
     * 返回格式化后的树形菜单结构，适用于前端路由渲染
     * 
     * @param int|null $userId 用户ID，为空时获取所有菜单
     * @return array 格式化后的菜单树结构
     */
    public function getAccessibleMenus(?int $userId = 0)
    {
        /** @var UserEntity $user */
        $user = request()->user;
        $permissionIds = $user->permission($userId);

        if (empty($permissionIds)) {
            return [];
        }

        /** @var \app\common\support\AndyModelCollection $menus */
        $menus = app(PermissionEntity::class)->whereIn('id', $permissionIds)
            ->where('status', 1)
            ->where('type', '!=', 'action')
            ->order(['sort' => 'asc', 'id' => 'asc'])
            ->select();

        // 格式化为前端需要的结构
        return $this->formatMenusForFrontend($menus->toTree());
    }

    /**
     * 格式化菜单为前端所需的路由结构
     * 
     * @param array $menus 树形菜单结构
     * @return array 格式化后的前端路由结构
     */
    public function formatMenusForFrontend(array $menus): array
    {
        return array_map(function ($menu) {
            // 处理元数据
            $meta = $this->processMenuMeta($menu);

            // 构建基本项
            $item = [
                'name'      => $this->generateMenuName($menu),
                'path'      => $menu['path'],
                'meta'      => $meta,
            ];

            // 添加组件信息（如果存在）
            $component = $this->resolveMenuComponent($menu);
            if (!empty($component)) {
                $item['component'] = $component;
            }

            // 递归处理子菜单
            if (!empty($menu['children'])) {
                $item['children'] = $this->formatMenusForFrontend($menu['children']);
            }

            return $item;
        }, $menus);
    }

    /**
     * 处理菜单元数据
     * 
     * @param array $menu 菜单项
     * @return array 处理后的元数据
     */
    protected function processMenuMeta(array $menu): array
    {
        $meta = !empty($menu['meta']) ? $menu['meta'] : [];

        // 高亮
        if ($menu['active_path']) {
            $meta['activePath'] = $menu['active_path'];
        }

        // 处理外部链接
        if ($menu['type'] === 'link') {
            $meta['link'] = $menu['link_src'];
        }

        // 处理嵌入式内容
        if ($menu['type'] === 'embedded') {
            $meta['iframeSrc'] = $menu['link_src'];
        }

        return $meta;
    }

    /**
     * 生成菜单名称
     * 
     * @param array $menu 菜单项
     * @return string 生成的菜单名称
     */
    protected function generateMenuName(array $menu): string
    {
        return 'menu_' . $menu['id'] . '_' . uniqid();
    }

    /**
     * 解析菜单组件
     * 
     * @param array $menu 菜单项
     * @return string|null 组件名称
     */
    protected function resolveMenuComponent(array $menu): ?string
    {
        if ($menu['type'] === 'embedded' || $menu['type'] === 'link') {
            return 'IFrameView';
        }

        return $menu['component'] ?? null;
    }
}
