<?php

namespace app\admin\service\factory;

use app\common\enums\OrderStatusEnum;
use app\common\model\Dealer;
use app\common\model\FactoryOrder;
use app\common\model\FactoryOrderStageLog;
use app\common\model\FactoryOrderAttachment;
use app\admin\entity\factory\Order as OrderEntity;
use think\facade\Db;

/**
 * 工厂订单阶段/权限服务
 */
class OrderStageService
{
    protected FactoryOrder $orderModel;
    protected FactoryOrderStageLog $stageLogModel;
    protected FactoryOrderAttachment $attachmentModel;
    protected OrderEntity $entity;

    public function __construct()
    {
        $this->orderModel = new FactoryOrder();
        $this->stageLogModel = new FactoryOrderStageLog();
        $this->attachmentModel = new FactoryOrderAttachment();
        $this->entity = new OrderEntity();
    }

    /**
     * 作用域：按用户过滤可见订单
     */
    public function applyVisibilityScope($query, $user)
    {
        if ($user->isNature()) {
            $query->whereIn('dealer_id', function ($sub) {
                $sub->name('factory_dealer')->where('is_nature', 1)->field('id');
            });
        }
        if ($user->isDealer()) {
            if (!$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            $query->where('dealer_id', $user->dealerId());
        }
        return $query;
    }

    /**
     * 数据域读取校验
     */
    public function ensureReadable($user, FactoryOrder $order): void
    {
        if ($user->isNature()) {
            $isNatureDealer = Dealer::where('id', $order->dealer_id)->value('is_nature') == 1;
            if (!$isNatureDealer) {
                throw new \RuntimeException('无权查看该订单');
            }
        }

        if ($user->isDealer()) {
            if (!$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            if ($order->dealer_id !== $user->dealerId()) {
                throw new \RuntimeException('无权查看该订单');
            }
        }
    }

    /**
     * 数据域写入校验（可选限制经销商仅草稿操作）
     */
    public function ensureOperable($user, FactoryOrder $order, bool $mustDraftForDealer = false): void
    {
        $this->ensureReadable($user, $order);

        if ($mustDraftForDealer && $user->isDealer()) {
            if ((string)$order->status !== OrderStatusEnum::DRAFT->value) {
                throw new \RuntimeException('已提交后不可操作该订单');
            }
        }
    }

    /**
     * 从配置获取流转规则
     */
    public function getTransitionsFromConfig(): array
    {
        return config('factory_order.transitions', []);
    }

    /**
     * 经销商允许的流转路径
     */
    public function dealerAllowedNext(string $current): array
    {
        if (in_array($current, [OrderStatusEnum::DRAFT->value, OrderStatusEnum::REJECTED->value], true)) {
            return [OrderStatusEnum::SUBMITTED->value];
        }
        return [];
    }

    /**
     * 阶段规则
     */
    public function rules(): array
    {
        return config('factory_order.stage_rules', []);
    }

    /**
     * 获取节点规则，未配置时提供默认附件类型（按状态名）
     */
    public function getStageRule(string $status): array
    {
        $rules = $this->rules();
        $rule = $rules[$status] ?? ['fields' => []];
        $enum = OrderStatusEnum::tryFrom($status);
        $defaultType = $enum ? strtolower($enum->name) : $status;
        $attachment = $rule['attachment'] ?? [];
        $rule['attachment'] = [
            'require' => !empty($attachment['require']),
            'type' => $attachment['type'] ?? $defaultType,
        ];
        return $rule;
    }

    /**
     * 校验节点必填字段与附件，并补齐默认附件类型
     */
    public function validateStageData(string $status, array $payload, array &$attachments): void
    {
        $rule = $this->getStageRule($status);

        $missingFields = [];
        foreach ($rule['fields'] ?? [] as $field) {
            $fieldName = $field['name'] ?? '';
            if (!$fieldName || empty($field['required'])) {
                continue;
            }
            if (!isset($payload[$fieldName]) || $payload[$fieldName] === '' || $payload[$fieldName] === null) {
                $missingFields[] = $fieldName;
            }
        }
        if (!empty($missingFields)) {
            throw new \RuntimeException('缺少必填字段: ' . implode(',', $missingFields));
        }

        $attachmentRule = $rule['attachment'];
        $autoType = (string)($attachmentRule['type'] ?? '');
        $requireAttachment = !empty($attachmentRule['require']);

        foreach ($attachments as &$att) {
            if (empty($att['attachment_type'])) {
                $att['attachment_type'] = $autoType;
            }
        }
        unset($att);

        if ($requireAttachment && empty($attachments)) {
            throw new \RuntimeException('请上传附件');
        }
    }

    /**
     * 构建阶段规则响应
     */
    public function buildStageRulesResponse(): array
    {
        $rules = [];
        foreach (OrderStatusEnum::cases() as $case) {
            $status = $case->value;
            $cfg = $this->getStageRule($status);
            $fields = [];
            foreach ($cfg['fields'] ?? [] as $field) {
                $fields[] = [
                    'name' => $field['name'] ?? '',
                    'label' => $field['label'] ?? '',
                    'type' => $field['type'] ?? 'input',
                    'required' => !empty($field['required']),
                ];
            }
            $rules[$status] = [
                'status' => $status,
                'status_label' => $case->label(),
                'fields' => $fields,
                'attachment' => [
                    'require' => !empty($cfg['attachment']['require']),
                    'type' => $cfg['attachment']['type'] ?? '',
                ],
            ];
        }
        return $rules;
    }

    /**
     * 构建流转映射
     */
    public function buildTransitionMap(bool $forDealer): array
    {
        if ($forDealer) {
            // 经销商特殊规则
            $map = [];
            foreach (OrderStatusEnum::cases() as $case) {
                $map[$case->value] = $this->dealerAllowedNext($case->value);
            }
            return $map;
        }
        
        // 从配置读取
        return $this->getTransitionsFromConfig();
    }

    /**
     * 状态流转：校验、记录阶段、附件、更新状态（事务）
     */
    public function transition(int $orderId, string $status, string $remark, array $payload, array $attachments, $user): array
    {
        if (!OrderStatusEnum::tryFrom($status)) {
            throw new \RuntimeException('状态值不合法');
        }
        if (!is_array($payload) || !is_array($attachments)) {
            throw new \RuntimeException('payload 或附件参数格式错误');
        }

        $order = $this->orderModel->where('id', $orderId)->find();
        if (!$order) {
            throw new \RuntimeException('订单不存在');
        }

        $this->ensureOperable($user, $order);

        $currentStatus = (string)$order->status;
        if (OrderStatusEnum::isTerminal($currentStatus)) {
            throw new \RuntimeException('终态订单不可流转');
        }

        $allowedNext = ($user->isDealer())
            ? $this->dealerAllowedNext($currentStatus)
            : ($this->getTransitionsFromConfig()[$currentStatus] ?? []);

        if (!in_array($status, $allowedNext, true)) {
            throw new \RuntimeException('状态流转不合法');
        }

        $this->validateStageData($status, $payload, $attachments);

        $stageLogId = Db::transaction(function () use ($order, $orderId, $status, $remark, $payload, $attachments) {
            $stageLogId = $this->stageLogModel->createBy([
                'order_id' => $orderId,
                'status' => $status,
                'remark' => $remark,
                'payload' => $payload,
                'operator_id' => request()->user?->id ?? 0,
            ]);

            if (!$stageLogId) {
                throw new \RuntimeException('状态记录失败');
            }

            if (!empty($attachments)) {
                $order->attachments()->saveAll(
                    $this->entity->mapAttachments($attachments, $status, $stageLogId, $orderId)
                );
            }

            $order->status = $status;
            if ($remark) {
                $order->remark = $remark;
            }
            $order->save();

            return $stageLogId;
        });

        return [
            'status' => $status,
            'status_label' => OrderStatusEnum::from($status)->label(),
            'stage_log_id' => $stageLogId,
        ];
    }

    /**
     * 编辑最新阶段记录（备注/payload/附件）
     */
    public function editLatestLog(int $orderId, int $stageLogId, string $remark, array $payload, array $attachments, $user): array
    {
        if (!is_array($payload) || !is_array($attachments)) {
            throw new \RuntimeException('payload 或附件参数格式错误');
        }

        $order = $this->orderModel->where('id', $orderId)->find();
        if (!$order) {
            throw new \RuntimeException('订单不存在');
        }

        $this->ensureOperable($user, $order);

        $log = $this->stageLogModel->where('id', $stageLogId)->where('order_id', $orderId)->find();
        if (!$log) {
            throw new \RuntimeException('阶段记录不存在');
        }

        $latestId = (int)$this->stageLogModel->where('order_id', $orderId)->order('id', 'desc')->value('id');
        if ($latestId !== (int)$log->id) {
            throw new \RuntimeException('仅允许编辑最新节点');
        }

        $status = (string)$log->status;
        $this->validateStageData($status, $payload, $attachments);

        Db::transaction(function () use ($order, $log, $remark, $payload, $attachments, $status) {
            $log->remark = $remark;
            $log->payload = $payload;
            $log->operator_id = request()->user?->id ?? $log->operator_id;
            $log->save();

            $this->attachmentModel
                ->where('order_id', $order->id)
                ->where('stage_log_id', $log->id)
                ->delete();
            if (!empty($attachments)) {
                $order->attachments()->saveAll(
                    $this->entity->mapAttachments($attachments, $status, (int)$log->id, (int)$order->id)
                );
            }
        });

        return [
            'stage_log_id' => (int)$log->id,
        ];
    }

    /**
     * 时间轴 + 规则/流转映射
     */
    public function timeline(int $orderId, $user): array
    {
        $order = $this->orderModel->where('id', $orderId)->find();
        if (!$order) {
            throw new \RuntimeException('订单不存在');
        }

        $this->ensureReadable($user, $order);

        $logs = $this->stageLogModel
            ->where('order_id', $orderId)
            ->order('id', 'asc')
            ->select();

        $attachments = $this->attachmentModel
            ->where('order_id', $orderId)
            ->order('id', 'asc')
            ->select();

        // 按 stage_log_id 分组附件
        $attachmentMap = [];
        $initialAttachments = []; // 初始附件（stage_log_id = 0）
        foreach ($attachments as $attachment) {
            if ($attachment->stage_log_id == 0) {
                $initialAttachments[] = $attachment->toArray();
            } else {
                $attachmentMap[$attachment->stage_log_id][] = $attachment->toArray();
            }
        }

        // 构建时间轴
        $timeline = [];
        foreach ($logs as $log) {
            $timeline[] = [
                ...$log->toArray(),
                'status_label' => OrderStatusEnum::tryFrom((string)$log->status)?->label() ?? '',
                'attachments' => $attachmentMap[$log->id] ?? [],
            ];
        }

        return [
            'order' => [
                'id' => $order->id,
                'order_no' => $order->order_no,
                'dealer_id' => (int)$order->dealer_id,
                'customer_name' => $order->customer_name ?? '',
                'customer_mobile' => $order->customer_mobile ?? '',
                'customer_address' => $order->customer_address ?? '',
                'status' => (string)$order->status,
                'status_label' => OrderStatusEnum::tryFrom((string)$order->status)?->label() ?? '',
                'total_amount' => (float)($order->total_amount ?? 0),
                'currency' => $order->currency ?? 'CNY',
                'expected_delivery_at' => $order->expected_delivery_at ?? null,
                'remark' => $order->remark ?? '',
                'created_at' => (int)($order->created_at ?? 0),
                'updated_at' => (int)($order->updated_at ?? 0),
                'creator_id' => (int)($order->creator_id ?? 0),
                'attachments' => $initialAttachments, // 初始附件
            ],
            'timeline' => $timeline,
            'stage_rules' => $this->buildStageRulesResponse(),
            'transitions' => $this->buildTransitionMap(false),
            'dealer_transitions' => $this->buildTransitionMap(true),
        ];
    }
}
