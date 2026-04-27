<?php

namespace app\admin\entity\factory;

use app\common\enums\OrderStatusEnum;
use app\common\model\FactoryOrder;
use app\common\model\FactoryOrderAttachment;
use app\common\support\AndyEntity;
use think\facade\Db;

class Order extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            // 显式指定模型，避免默认解析到 app\common\model\Order
            'modelClass' => \app\common\model\FactoryOrder::class,
        ];
    }

    /**
     * 创建订单并处理基础附件
     */
    public function createWithAttachments(array $data): int
    {
        return Db::transaction(function () use ($data) {
            $orderId = $this->storeBy($data);
            if (!$orderId) {
                throw new \RuntimeException('创建订单失败');
            }

            /** @var FactoryOrder|null $order */
            $order = (new FactoryOrder())->find($orderId);
            $status = isset($data['status']) ? (string)$data['status'] : OrderStatusEnum::DRAFT->value;

            if ($order && !empty($data['attachments'])) {
                $order->attachments()->saveAll($this->mapAttachments($data['attachments'], $status, 0, (int)$orderId));
            }

            return (int)$orderId;
        });
    }

    /**
     * 更新订单并覆盖基础附件
     */
    public function updateWithAttachments(int $id, array $data): int
    {

        /** @var FactoryOrder|null $order */
        $order = (new FactoryOrder())->where('id', $id)->find();
        if (!$order) {
            throw new \RuntimeException('订单不存在');
        }

        $user = request()->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            if ($order->dealer_id !== $user->dealerId()) {
                throw new \RuntimeException('无权操作该订单');
            }
            if ((string)$order->status !== OrderStatusEnum::DRAFT->value) {
                throw new \RuntimeException('已提交后不可编辑');
            }
        }

        Db::transaction(function () use ($id, $data) {
            $this->updateBy($id, $data);

            /** @var FactoryOrder|null $current */
            $current = (new FactoryOrder())->where('id', $id)->find();
            $status = $current ? (string)$current->status : OrderStatusEnum::DRAFT->value;

            (new FactoryOrderAttachment())
                ->where('order_id', $id)
                ->where('stage_log_id', 0)
                ->delete();

            if ($current && !empty($data['attachments'])) {
                $current->attachments()->saveAll($this->mapAttachments($data['attachments'], $status, 0, $id));
            }
        });

        return $id;
    }

    /**
     * 附件参数映射
     */
    public function mapAttachments(array $attachments, string $status, int $stageLogId, int $orderId): array
    {
        $result = [];
        foreach ($attachments as $file) {
            if (!is_array($file)) {
                continue;
            }
            $result[] = [
                'order_id' => $orderId,
                'stage_log_id' => $stageLogId,
                'status' => $status,
                'attachment_type' => (string)($file['attachment_type'] ?? ''),
                'attachment_id' => (int)($file['attachment_id'] ?? 0),
                'path' => (string)($file['path'] ?? ''),
                'url' => (string)($file['url'] ?? ($file['fileUrl'] ?? '')),
                'type' => (string)($file['type'] ?? ($file['mime_type'] ?? '')),
                'file_ext' => (string)($file['file_ext'] ?? ''),
                'size' => (int)($file['size'] ?? ($file['file_size'] ?? 0)),
                'name' => (string)($file['name'] ?? ($file['filename'] ?? '')),
            ];
        }
        return $result;
    }
}
