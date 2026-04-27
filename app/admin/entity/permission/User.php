<?php

namespace app\admin\entity\permission;

use app\common\support\AndyEntity;
use app\admin\service\Permission as PermissionService;
use app\admin\entity\permission\Permission as PermissionEntity;
use app\common\model\Department as DepartmentModel;

class User extends AndyEntity
{

    public function permission(int $user_id = 0)
    {
        if ($this->isSuperAdmin()) {
            $permissionIds = PermissionEntity::select()->column('id');
        } else {
            $roles = $user_id ? $this->find($user_id)->getRoles() : $this->getRoles();
            $permissionIds = [];
            /* @var Roles $role */
            foreach ($roles as $role) {
                $permissionIds = array_merge($permissionIds, $role->getPermissions()->column('id'));
            }
        }
        return $permissionIds;
    }
    /**
     * 获取用户可访问的菜单列表
     * 
     * 返回格式化后的树形菜单结构，适用于前端路由渲染
     * 
     * @return array 格式化后的菜单树结构
     */
    public function getAccessibleMenus(): array
    {
        // 使用 Permission 服务类处理菜单逻辑
        return (new PermissionService())->getAccessibleMenus();
    }

    /**
     * 重置用户密码
     * @param int $userId 用户ID
     * @return array 返回重置结果和新密码
     */
    public function resetPassword(int $userId)
    {
        $user = $this->findOrFail($userId);

        // 更新用户密码
        return $this->updateBy($userId, ['password' => '123456']);
    }

    /**
     * 获取用户所属门店列表
     *
     * @param int|null $userId 用户ID，为空时获取当前用户的门店
     * @return \think\Collection 门店集合
     */
    public function getUserStores(?int $userId = null)
    {
        // 如果没有传入用户ID，使用当前登录用户ID
        if ($userId === null) {
            $userId = request()->user->id;
        }

        $user = $this->find($userId);

        if (!$user) {
            return collect([]);
        }


        // 超级管理员返回所有门店
        if ($user->isSuperAdmin()) {
            return app(DepartmentModel::class)
                ->where('is_store', 2)
                ->order('sort asc')
                ->select();
        }

        // 获取用户所有部门
        $departments = $user->getDepartments();

        // 筛选出门店（is_store = 2）
        return $departments->where('is_store', 2);
    }

    /**
     * 判断用户是否有权限执行指定操作
     *
     * 支持三种使用方式：
     * 1. can() - 自动检测当前请求的权限
     * 2. can('methodName') - 检查当前控制器下指定方法的权限
     * 3. can('Module@Controller@method') - 检查指定完整权限码
     *
     * @param string|null $permission 权限标识或操作名，格式：'method' 或 'module@controller@action'
     * @return bool
     */
    public function can(string $permission = null): bool
    {
        // * 超级管理员拥有所有权限
        if ($this->isSuperAdmin()) {
            return true;
        }

        // * 构建需要检查的权限码
        $permissionCode = $this->buildPermissionCode($permission);

        // * 获取用户拥有的权限码列表
        $accessibleCodes = $this->getAccessibleCodes($this);

        // * 检查权限码是否存在于用户权限列表中
        return in_array($permissionCode, $accessibleCodes, true);
    }

    /**
     * 构建权限码
     * 
     * 根据传入参数的不同格式，构建标准的权限码
     * 
     * @param string|null $permission 权限标识
     * @return string 格式化的权限码
     */
    private function buildPermissionCode(?string $permission): string
    {
        // ! 如果传入了完整权限码（包含@符号），直接返回
        if ($permission && str_contains($permission, '@')) {
            return $permission;
        }

        // * 从路由获取当前的模块、控制器、方法信息
        $routeInfo = $this->parseCurrentRoute();

        // * 如果传入了方法名，则替换默认方法
        $action = $permission ?: $routeInfo['action'];

        // * 构建权限码：module@controller@action 或 controller@action
        if ($routeInfo['module']) {
            return $routeInfo['module'] . '@' . $routeInfo['controller'] . '@' . $action;
        } else {
            return $routeInfo['controller'] . '@' . $action;
        }
    }

    /**
     * 解析当前路由信息，获取模块、控制器、方法
     * 
     * @return array 包含module、controller、action的数组
     */
    private function parseCurrentRoute(): array
    {
        $route = request()->rule()->getRoute();

        // * 移除命名空间前缀
        $relativePath = str_replace('app\\admin\\controller\\', '', $route);

        // * 处理两种分隔符格式：/ 或 @
        if (str_contains($relativePath, '/')) {
            // 格式：develop\OnlineUser/statistics
            [$controllerPath, $action] = explode('/', $relativePath, 2);
        } elseif (str_contains($relativePath, '@')) {
            // 格式：develop\OnlineUser@statistics
            [$controllerPath, $action] = explode('@', $relativePath, 2);
        } else {
            // 异常情况处理
            $controllerPath = $relativePath;
            $action = 'index';
        }

        // * 分离模块和控制器
        if (str_contains($controllerPath, '\\')) {
            [$module, $controller] = explode('\\', $controllerPath, 2);
        } else {
            $module = null;
            $controller = $controllerPath;
        }

        // * 标准化大小写：确保与数据库存储格式一致
        return [
            'module' => $module ? strtolower($module) : null,     // 模块名小写
            'controller' => $controller,                          // 控制器名保持原样（首字母大写）
            'action' => $action                    // 方法名小写
        ];
    }

    /**
     * 获取用户可访问的权限码
     * 
     * 返回格式与 can 方法验证逻辑保持一致
     * 格式：module@controller@action 或 controller@action
     * 
     * @param object $user 用户对象
     * @return array 权限码数组
     */
    public function getAccessibleCodes($user): array
    {
        // 超级管理员直接返回通配符权限码
        if ($user->isSuperAdmin()) {
            return ['*'];
        }

        // 超级管理员拥有所有权限，否则仅获取用户拥有的 action 权限
        $query = PermissionEntity::where('type', 'action')->field(['module', 'auth_code']);
        $permissionIds = $user->permission();
        $query = $query->whereIn('id', $permissionIds);
        $permissions = $query->select();

        $codes = [];
        foreach ($permissions as $permission) {
            if (empty($permission->auth_code)) {
                continue;
            }

            // 统一权限码格式：module@controller@action 或 controller@action
            if ($permission->module) {
                $codes[] = $permission->module . '@' . $permission->auth_code;
            } else {
                $codes[] = $permission->auth_code;
            }
        }

        return array_unique($codes);
    }
}
