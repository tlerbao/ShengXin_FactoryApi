<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\admin\entity\permission\Permission as PermissionEntity;
use think\Request;
use think\Response;

/**
 * @property PermissionEntity $entity
 */
class Permission extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new PermissionEntity();
    }

    public function index()
    {
        return $this->success($this->entity->getPermissionList());
    }

    public function save()
    {
        return $this->success($this->entity->createPermission($this->request->all()));
    }

    public function menuTree()
    {
        return $this->success($this->entity->getMenuTree());
    }

    public function addDefaultActions()
    {
        $parentId = $this->request->param('parent_id');
        $selectedActions = $this->request->param('selected_actions', []);

        return $this->success($this->entity->addDefaultActions($parentId, $selectedActions));
    }

    /**
     * 批量排序
     *
     * @time 2023/12/01 15:00
     * @param Request $request
     * @return Response
     */
    public function sort(Request $request): Response
    {
        $sortData = $request->post('sortData');

        if (empty($sortData) || !is_array($sortData)) {
            return $this->error('参数错误');
        }

        $result = $this->entity->batchUpdateSort($sortData);

        return $result ?
            $this->success('排序更新成功') :
            $this->error('排序更新失败');
    }
}
