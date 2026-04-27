<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\Config as ConfigEntity;
use think\Request;
use think\Response;
use think\response\Json;

/**
 * @property ConfigEntity $entity
 */
class Config extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new ConfigEntity();
    }

    public function index()
    {
        $group = $this->request->param('group', '');

        return $this->success($this->entity->setBeforeGetList(function ($query) use ($group) {
            if (empty($group)) {
                return  $query->order('id', 'asc');
            }
            return $query->order('sort', 'asc')->order('id', 'asc');
        })->getList());
    }

    /**
     * 获取配置分组列表
     */
    public function groups(): Json
    {
        $groups = $this->entity->getGroups();
        return $this->success($groups, '获取成功');
    }

    /**
     * 获取分组配置项
     */
    public function group(): Json
    {
        $group = $this->request->param('group', '');
        if (empty($group)) {
            return $this->error('分组参数不能为空');
        }

        $configs = $this->entity->getGroupConfigs($group);
        return $this->success($configs, '获取成功');
    }

    public function options()
    {
        $option = $this->request->param('option', '');

        if (empty($option)) {
            return $this->error('option参数不能为空');
        }

        $options = $this->entity->getConfigOptions($option);
        return $this->success($options, '获取成功');
    }



    /**
     * 获取分组配置（用于系统设置）
     */
    public function settings(): Json
    {
        $group = $this->request->param('group', '');
        if (empty($group)) {
            return $this->error('分组参数不能为空');
        }

        $configs = $this->entity->getGroupConfigs($group);
        return $this->success(['configs' => $configs], '获取成功');
    }

    /**
     * 保存系统设置
     */
    public function saveSettings(): Json
    {
        $data = $this->request->param();

        if (empty($data)) {
            return $this->error('配置数据不能为空');
        }

        try {
            $this->entity->saveConfigs($data);
            return $this->success('保存成功');
        } catch (\Exception $e) {
            return $this->error('保存失败：' . $e->getMessage());
        }
    }

    /**
     * 获取实例配置
     */
    public function instance(): Json
    {
        $instance = $this->request->param('instance', '');
        if (empty($instance)) {
            return $this->error('实例参数不能为空');
        }

        $config = ConfigEntity::getInstanceConfig($instance);
        return $this->success($config, '获取成功');
    }

    /**
     * 获取单个配置
     */
    public function getValue(): Json
    {
        $key = $this->request->param('key', '');
        if (empty($key)) {
            return $this->error('配置键不能为空');
        }

        $value = ConfigEntity::get($key);
        return $this->success(['value' => $value], '获取成功');
    }

    /**
     * 刷新缓存
     */
    public function refreshCache(): Json
    {
        try {
            ConfigEntity::refreshCache();
            return $this->success('缓存刷新成功');
        } catch (\Exception $e) {
            return $this->error('缓存刷新失败：' . $e->getMessage());
        }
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

        return $result ?
            $this->success('排序更新成功') :
            $this->error('排序更新失败');
    }
}
