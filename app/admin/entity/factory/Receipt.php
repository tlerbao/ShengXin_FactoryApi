<?php

namespace app\admin\entity\factory;

use app\common\enums\FactoryReceiptStatusEnum;
use app\common\model\FactoryReceipt;
use app\common\model\FactoryReceiptApprovalLog;
use app\common\support\AndyEntity;
use think\facade\Db;

class Receipt extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'modelClass' => FactoryReceipt::class,
        ];
    }

    public function createReceipt(array $data): int
    {
        unset(
            $data['id'],
            $data['status'],
            $data['confirmed_by'],
            $data['confirmed_at'],
            $data['confirm_remark'],
            $data['approval_round'],
            $data['submitted_by'],
            $data['submitted_at']
        );
        $data['dealer_id'] = $this->resolveDealerId((int)($data['dealer_id'] ?? 0));
        $data['status'] = FactoryReceiptStatusEnum::DRAFT->value;
        $data['approval_round'] = 0;
        $data['submitted_by'] = 0;
        $data['submitted_at'] = 0;

        $receiptId = $this->storeBy($data);
        if (!$receiptId) {
            throw new \RuntimeException('创建收款记录失败');
        }

        return (int)$receiptId;
    }

    public function updateReceipt(int $id, array $data): int
    {
        $userId = (int)(request()->user->id ?? 0);
        unset(
            $data['id'],
            $data['status'],
            $data['confirmed_by'],
            $data['confirmed_at'],
            $data['confirm_remark'],
            $data['approval_round'],
            $data['submitted_by'],
            $data['submitted_at']
        );
        $data['dealer_id'] = $this->resolveDealerId((int)($data['dealer_id'] ?? 0));

        Db::transaction(function () use ($id, $data, $userId) {
            $receipt = $this->findReceiptForUpdate($id);
            $this->assertDraftCreator($receipt, $userId);
            $receipt->save($this->filterData($data));
        });

        return $id;
    }

    public function submit(int $id, int $userId): int
    {
        Db::transaction(function () use ($id, $userId) {
            $receipt = $this->findReceiptForUpdate($id);
            $this->assertDraftCreator($receipt, $userId);

            $fromStatus = (string)$receipt->status;
            $round = (int)$receipt->approval_round + 1;
            $toStatus = FactoryReceiptStatusEnum::PENDING->value;

            $receipt->save([
                'status' => $toStatus,
                'approval_round' => $round,
                'submitted_by' => $userId,
                'submitted_at' => time(),
                'confirmed_by' => 0,
                'confirmed_at' => 0,
                'confirm_remark' => '',
            ]);

            $this->createApprovalLog($receipt, FactoryReceiptApprovalLog::ACTION_SUBMIT, $fromStatus, $toStatus, $userId, '', $round);
        });

        return $id;
    }

    public function confirm(int $id, int $userId, int $approvalRound, string $remark = ''): int
    {
        Db::transaction(function () use ($id, $userId, $approvalRound, $remark) {
            $receipt = $this->findReceiptForUpdate($id);
            if ((string)$receipt->status !== FactoryReceiptStatusEnum::PENDING->value) {
                throw new \RuntimeException('只有待确认收款可以确认');
            }
            $this->assertApprovalRound($receipt, $approvalRound);

            $fromStatus = (string)$receipt->status;
            $toStatus = FactoryReceiptStatusEnum::CONFIRMED->value;
            $round = (int)$receipt->approval_round;

            $receipt->save([
                'status' => $toStatus,
                'confirmed_by' => $userId,
                'confirmed_at' => time(),
                'confirm_remark' => $remark,
            ]);

            $this->createApprovalLog($receipt, FactoryReceiptApprovalLog::ACTION_CONFIRM, $fromStatus, $toStatus, $userId, $remark, $round);
        });

        return $id;
    }

    public function reject(int $id, int $userId, int $approvalRound, string $remark): int
    {
        Db::transaction(function () use ($id, $userId, $approvalRound, $remark) {
            $receipt = $this->findReceiptForUpdate($id);
            if ((string)$receipt->status !== FactoryReceiptStatusEnum::PENDING->value) {
                throw new \RuntimeException('只有待确认收款可以退回');
            }
            $this->assertApprovalRound($receipt, $approvalRound);

            $fromStatus = (string)$receipt->status;
            $toStatus = FactoryReceiptStatusEnum::DRAFT->value;
            $round = (int)$receipt->approval_round;

            $receipt->save([
                'status' => $toStatus,
                'submitted_by' => 0,
                'submitted_at' => 0,
                'confirmed_by' => 0,
                'confirmed_at' => 0,
                'confirm_remark' => '',
            ]);

            $this->createApprovalLog($receipt, FactoryReceiptApprovalLog::ACTION_REJECT, $fromStatus, $toStatus, $userId, $remark, $round);
        });

        return $id;
    }

    public function deleteDraft(int $id, int $userId): bool
    {
        return Db::transaction(function () use ($id, $userId) {
            $receipt = $this->findReceiptForUpdate($id);
            $this->assertDraftCreator($receipt, $userId);
            return (bool)$receipt->delete();
        });
    }

    public function deleteDrafts(array $ids, int $userId): bool
    {
        Db::transaction(function () use ($ids, $userId) {
            foreach ($ids as $id) {
                $receipt = $this->findReceiptForUpdate((int)$id);
                $this->assertDraftCreator($receipt, $userId);
                $receipt->delete();
            }
        });

        return true;
    }

    public function ensureDraftCreator(int $id, int $userId): FactoryReceipt
    {
        $receipt = $this->findReceipt($id);
        $this->assertDraftCreator($receipt, $userId);

        return $receipt;
    }

    public function approvalLogs(int $receiptId)
    {
        return (new FactoryReceiptApprovalLog())
            ->where('receipt_id', $receiptId)
            ->order('created_at', 'asc')->order('id', 'asc')
            ->select();
    }

    protected function assertDraftCreator(FactoryReceipt $receipt, int $userId): void
    {
        if ((string)$receipt->status !== FactoryReceiptStatusEnum::DRAFT->value) {
            throw new \RuntimeException('只有草稿状态可以编辑或删除');
        }
        if ((int)$receipt->creator_id !== $userId) {
            throw new \RuntimeException('只有创建人可以操作草稿收款');
        }
    }

    protected function assertApprovalRound(FactoryReceipt $receipt, int $approvalRound): void
    {
        if ($approvalRound <= 0 || (int)$receipt->approval_round !== $approvalRound) {
            throw new \RuntimeException('单据已更新，请刷新后重试');
        }
    }

    protected function resolveDealerId(int $dealerId): int
    {
        if ($dealerId > 0) {
            return $dealerId;
        }

        $user = request()->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            return $user->dealerId();
        }

        throw new \RuntimeException('请选择经销商');
    }

    protected function createApprovalLog(
        FactoryReceipt $receipt,
        string $action,
        string $fromStatus,
        string $toStatus,
        int $operatorId,
        string $remark,
        int $approvalRound
    ): void {
        $log = new FactoryReceiptApprovalLog();
        $log->save([
            'receipt_id' => (int)$receipt->id,
            'approval_round' => $approvalRound,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'operator_id' => $operatorId,
            'operator_name' => $this->operatorName(),
            'remark' => $remark,
            'receipt_snapshot' => $this->receiptSnapshot($receipt),
        ]);
    }

    protected function receiptSnapshot(FactoryReceipt $receipt): array
    {
        return [
            'receipt_no' => (string)$receipt->receipt_no,
            'dealer_id' => (int)$receipt->dealer_id,
            'dealer_name' => (string)$receipt->dealer_name,
            'amount' => $receipt->amount,
            'receipt_date' => $receipt->receipt_date,
            'payment_method' => (string)$receipt->payment_method,
            'payment_method_label' => (string)$receipt->payment_method_label,
            'transaction_no' => (string)$receipt->transaction_no,
            'voucher_images' => $receipt->voucher_images,
            'remark' => (string)$receipt->remark,
            'status' => (string)$receipt->status,
            'status_label' => (string)$receipt->status_label,
            'approval_round' => (int)$receipt->approval_round,
        ];
    }

    protected function operatorName(): string
    {
        $user = request()->user;
        if (!$user) {
            return '';
        }

        return (string)($user->fullname ?? $user->username ?? $user->id ?? '');
    }

    public function findReceipt(int $id): FactoryReceipt
    {
        /** @var FactoryReceipt|null $receipt */
        $receipt = (new FactoryReceipt())->where('id', $id)->find();
        if (!$receipt) {
            throw new \RuntimeException('收款记录不存在');
        }

        return $receipt;
    }

    protected function findReceiptForUpdate(int $id): FactoryReceipt
    {
        /** @var FactoryReceipt|null $receipt */
        $receipt = (new FactoryReceipt())->where('id', $id)->lock(true)->find();
        if (!$receipt) {
            throw new \RuntimeException('收款记录不存在');
        }

        return $receipt;
    }
}
