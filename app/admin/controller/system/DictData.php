<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\DictData as DictDataEntity;
use think\Request;
use think\Response;

/**
 * @property DictDataEntity $entity
 */
class DictData extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new DictDataEntity();
    }

    /**
     * 获取所有字典数据
     * @return Response 
     */
    public function all()
    {
        return $this->success($this->entity->getAllDictData());
    }

    /**
     * 获取指定字典数据
     * @param string $code 字典代码
     * @return Response 
     */
    public function readByCode(string $code)
    {
        return $this->success($this->entity->getDictData($code));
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
        $ids = $request->post('ids');

        if (empty($ids)) {
            return $this->error('参数错误');
        }

        $result = $this->entity->batchSort($ids, 'sort', 10, false);

        // 排序成功后刷新字典缓存
        if ($result) {
            $this->entity->refreshAllCache();
        }

        return $result ?
            $this->success('排序更新成功') :
            $this->error('排序更新失败');
    }

    /**
     * 刷新缓存
     * @return Response 
     */
    public function refreshCache()
    {
        return $this->success($this->entity->refreshAllCache());
    }

    /**
     * 清除缓存
     * @return Response 
     */
    public function clearCache()
    {
        return $this->success($this->entity->clearAllCache());
    }
}
