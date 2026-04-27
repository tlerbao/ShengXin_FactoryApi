<?php

namespace app\admin\controller\factory;

use app\admin\controller\AdminController;
use app\admin\entity\factory\Order as OrderEntity;
use app\admin\service\factory\OrderStageService;
use app\admin\validate\FactoryOrderValidate;
use app\common\enums\OrderStatusEnum;
use app\common\model\FactoryOrder;
use app\common\model\FactoryOrderAttachment;
use think\exception\ValidateException;
use think\response\Json;

/**
 * 工厂订单控制器
 *
 * @property OrderEntity $entity
 */
class Order extends AdminController
{
    protected FactoryOrder $orderModel;
    protected FactoryOrderAttachment $orderAttachmentModel;
    protected OrderStageService $stageService;

    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new OrderEntity();
        $this->orderModel = new FactoryOrder();
        $this->orderAttachmentModel = new FactoryOrderAttachment();
        $this->stageService = new OrderStageService();
    }

    public function index()
    {
        $user = $this->user();
        try {
            return $this->success($this->entity->setBeforeGetList(function ($query) use ($user) {
                return $this->stageService
                    ->applyVisibilityScope($query, $user)
                    ->with(['attachments', 'dealer']);
            })->getList());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

    }

    /**
     * 创建订单（支持基础附件）
     */
    public function save(): Json
    {
        $data = $this->request->all();
        try {
            (new FactoryOrderValidate())->scene('create')->failException(true)->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        }

        return $this->success($this->entity->createWithAttachments($data), '创建成功');
    }

    /**
     * 更新订单（覆盖基础附件）
     */
    public function update($id)
    {
        $data = $this->request->all();
        $data['id'] = (int)$id;
        try {
            (new FactoryOrderValidate())->scene('update')->failException(true)->check($data);
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        }

        return $this->success($this->entity->updateWithAttachments((int)$id, $data), '更新成功');
    }

    /**
     * 读取详情（附带基础附件）
     */
    public function read($id)
    {
        $user = $this->user();
        $order = $this->orderModel->with('dealer')->where('id', $id)->find();
        if (!$order) {
            return $this->error('订单不存在');
        }

        try {
            $this->stageService->ensureReadable($user, $order);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

        $attachments = $this->orderAttachmentModel
            ->where('order_id', $id)
            ->where('stage_log_id', 0)
            ->select()
            ->toArray();

        return $this->success([
            ...$order->toArray(),
            'attachments' => $attachments,
        ]);
    }

    /**
     * 删除（限制经销商仅删除草稿）
     */
    public function delete($id)
    {
        $user = $this->user();
        $order = $this->orderModel->where('id', $id)->find();
        if (!$order) {
            return $this->error('订单不存在');
        }

        try {
            $this->stageService->ensureOperable($user, $order, true);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

        return parent::delete($id);
    }

    /**
     * 状态流转 + 节点资料/附件
     */
    public function stage(int $id): Json
    {
        $user = $this->user();
        $status = (string)$this->request->post('status', '');
        $remark = (string)$this->request->post('remark', '');
        $payload = $this->request->post('payload', []);
        $attachments = $this->request->post('attachments', []);

        try {
            $result = $this->stageService->transition($id, $status, $remark, $payload, $attachments, $user);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

        return $this->success($result, '状态已更新');
    }

    /**
     * 编辑最新阶段记录（仅允许编辑最新节点的备注/payload/附件，状态不变）
     */
    public function updateStageLog(int $id, int $stageLogId): Json
    {

        $user = $this->user();
        $remark = (string)$this->request->post('remark', '');
        $payload = $this->request->post('payload', []);
        $attachments = $this->request->post('attachments', []);

        try {
            $result = $this->stageService->editLatestLog($id, $stageLogId, $remark, $payload, $attachments, $user);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

        return $this->success($result, '节点已更新');
    }

    /**
     * 阶段配置（前后端共用的字段/附件/流转规则）
     */
    public function config(): Json
    {
        $user = $this->user();
        $isDealer = (is_object($user) && method_exists($user, 'isDealer')) ? $user->isDealer() : false;

        return $this->success([
            'status_options' => $this->getStatusOptions(),
            'stage_rules' => $this->buildStageRulesResponse(),
            'transitions' => $this->buildTransitionMap(false),
            'dealer_transitions' => $this->buildTransitionMap(true),
            'is_dealer' => $isDealer,
        ]);
    }

    /**
     * 状态时间轴
     */
    public function timeline(int $id): Json
    {
        $user = $this->user();
        try {
            $result = $this->stageService->timeline($id, $user);
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }

        return $this->success($result);
    }

    /**
     * 经销商允许的流转路径
     */
    protected function dealerAllowedNext(string $current): array
    {
        return $this->stageService->dealerAllowedNext($current);
    }

    /**
     * 构建状态选项（按枚举定义顺序）
     */
    protected function getStatusOptions(): array
    {
        $options = [];
        foreach (OrderStatusEnum::cases() as $case) {
            $options[] = [
                'value' => $case->value,
                'label' => $case->label(),
            ];
        }
        return $options;
    }

    /**
     * 构建阶段规则响应
     */
    protected function buildStageRulesResponse(): array
    {
        return $this->stageService->buildStageRulesResponse();
    }

    /**
     * 获取节点规则，未配置时提供默认附件类型（按状态名）
     */
    protected static function getStageRule(string $status): array
    {
        return (new OrderStageService())->getStageRule($status);
    }

    /**
     * 构建流转映射
     */
    protected function buildTransitionMap(bool $forDealer): array
    {
        return $this->stageService->buildTransitionMap($forDealer);
    }
}
