<?php

namespace app\admin\controller\factory;

use app\admin\controller\AdminController;
use app\admin\entity\factory\Notice as NoticeEntity;

/**
 * 公告管理控制器
 *
 * @property NoticeEntity $entity
 */
class Notice extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new NoticeEntity();
    }

    /**
     * 公开公告列表（仅返回启用状态的公告）
     * 不需要权限控制，所有登录用户可访问
     *
     * @return \think\Response
     */
    public function list()
    {
        $this->entity->setBeforeGetList(function ($query) {
            return $query->where('status', 1);
        });

        return $this->success($this->entity->getList());
    }

    /**
     * 置顶/取消置顶
     *
     * @param int $id 公告ID
     * @return \think\Response
     */
    public function top(int $id)
    {
        $notice = $this->entity->find($id);
        if (!$notice) {
            return $this->error('公告不存在');
        }

        $notice->is_top = $notice->is_top ? 0 : 1;
        $notice->save();

        return $this->success([
            'is_top' => $notice->is_top,
            'message' => $notice->is_top ? '置顶成功' : '取消置顶成功',
        ]);
    }
}
