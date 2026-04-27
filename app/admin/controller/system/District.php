<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\District as DistrictEntity;
use think\Request;
use think\Response;

/**
 * 行政区划
 *
 * @property DistrictEntity $entity
 */
class District extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new DistrictEntity();
    }

    /**
     * 获取子级列表（懒加载）
     */
    public function children(Request $request): Response
    {
        $parentId = (int)$request->get('parent_id', 0);

        return $this->success($this->entity->getChildrenList($parentId));
    }

    /**
     * 获取指定地区的路径，用于前端回显
     */
    public function path(int $id): Response
    {
        $id = (int)$id;

        if ($id <= 0) {
            return $this->error('参数错误');
        }

        $path = $this->entity->getPath($id);

        if (empty($path)) {
            return $this->error('地区不存在或数据缺失');
        }

        return $this->success($path);
    }
}
