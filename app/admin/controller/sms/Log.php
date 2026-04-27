<?php

namespace app\admin\controller\sms;

use app\admin\controller\AdminController;
use app\admin\entity\sms\SmsLog as SmsLogEntity;

/**
 * @property SmsLogEntity $entity
 */
class Log extends AdminController
{

    public function initialize()
    {
        parent::initialize();
        $this->entity = new SmsLogEntity();
    }

    public function index()
    {
        return $this->success($this->entity->setBeforeGetList(function ($query) {
            $query->with(['provider', 'template', 'creator']);
            return $query;
        })->getList());
    }

    /**
     * 重发失败短信
     */
    public function resend()
    {
        $ids = $this->request->param('ids', []);

        if (empty($ids)) {
            return $this->error('请选择要重发的记录');
        }

        $results = $this->entity->resendFailed($ids);

        $successCount = count(array_filter($results, fn($item) => $item['success']));
        $failCount = count($results) - $successCount;

        return $this->success([
            'total' => count($results),
            'success_count' => $successCount,
            'fail_count' => $failCount,
            'details' => $results
        ]);
    }
}
