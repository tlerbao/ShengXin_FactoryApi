<?php

namespace app\admin\controller\factory;

use app\admin\controller\AdminController;
use app\admin\entity\factory\Receipt as ReceiptEntity;
use app\admin\validate\FactoryReceiptValidate;
use app\common\model\FactoryReceipt;
use think\exception\ValidateException;
use think\response\Json;

/**
 * 工厂收款控制器
 *
 * @property ReceiptEntity $entity
 */
class Receipt extends AdminController
{
    protected FactoryReceipt $receiptModel;

    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new ReceiptEntity();
        $this->receiptModel = new FactoryReceipt();
    }

    public function index()
    {
        $user = $this->user();
        try {
            return $this->success($this->entity->setBeforeGetList(function ($query) use ($user) {
                if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
                    if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                        throw new \RuntimeException('经销商账号未绑定经销商');
                    }
                    $query = $query->where('dealer_id', $user->dealerId());
                }

                $startDate = (string)$this->request->get('receipt_date_start', '');
                $endDate = (string)$this->request->get('receipt_date_end', '');
                if ($startDate !== '') {
                    $query = $query->where('receipt_date', '>=', $startDate);
                }
                if ($endDate !== '') {
                    $query = $query->where('receipt_date', '<=', $endDate);
                }

                return $query->with(['dealer', 'confirmer', 'creatorUser']);
            })->getList());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function save(): Json
    {
        $data = $this->request->all();
        try {
            (new FactoryReceiptValidate())->scene('create')->failException(true)->check($data);
            return $this->success($this->entity->createReceipt($data), '创建成功');
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function read($id)
    {
        $user = $this->user();
        $receipt = $this->receiptModel->with(['dealer', 'confirmer', 'creatorUser'])->where('id', $id)->find();
        if (!$receipt) {
            return $this->error('收款记录不存在');
        }

        if (!$this->canAccessReceipt($receipt, $user)) {
            return $this->error('无权查看该收款记录');
        }

        $receipt->setAttr('approval_logs', $this->entity->approvalLogs((int)$id));

        return $this->success($receipt);
    }

    public function update($id)
    {
        $data = $this->request->all();
        $data['id'] = (int)$id;
        try {
            (new FactoryReceiptValidate())->scene('update')->failException(true)->check($data);
            return $this->success($this->entity->updateReceipt((int)$id, $data), '更新成功');
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $receipt = $this->entity->findReceipt((int)$id);
            if (!$this->canAccessReceipt($receipt, $this->user())) {
                return $this->error('无权删除该收款记录');
            }
            return $this->success($this->entity->deleteDraft((int)$id, (int)$this->user()->id), '删除成功');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function deletes()
    {
        $ids = $this->request->param('ids', []);
        $ids = is_array($ids) ? $ids : explode(',', (string)$ids);
        try {
            foreach ($ids as $id) {
                $receipt = $this->entity->findReceipt((int)$id);
                if (!$this->canAccessReceipt($receipt, $this->user())) {
                    return $this->error('无权删除该收款记录');
                }
            }
            return $this->success($this->entity->deleteDrafts($ids, (int)$this->user()->id), '删除成功');
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }


    public function submit(int $id): Json
    {
        $data = ['id' => $id];

        try {
            (new FactoryReceiptValidate())->scene('submit')->failException(true)->check($data);
            return $this->success($this->entity->submit($id, (int)$this->user()->id), '提交成功');
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function confirm(int $id): Json
    {
        $data = [
            'id' => $id,
            'approval_round' => (int)$this->request->post('approval_round', 0),
            'confirm_remark' => (string)$this->request->post('confirm_remark', ''),
        ];

        try {
            (new FactoryReceiptValidate())->scene('confirm')->failException(true)->check($data);
            return $this->success($this->entity->confirm($id, (int)$this->user()->id, $data['approval_round'], $data['confirm_remark']), '确认成功');
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function reject(int $id): Json
    {
        $data = [
            'id' => $id,
            'approval_round' => (int)$this->request->post('approval_round', 0),
            'remark' => trim((string)$this->request->post('remark', '')),
        ];

        if ($data['remark'] === '') {
            return $this->error('请输入退回原因');
        }

        try {
            (new FactoryReceiptValidate())->scene('reject')->failException(true)->check($data);
            return $this->success($this->entity->reject($id, (int)$this->user()->id, $data['approval_round'], $data['remark']), '退回成功');
        } catch (ValidateException $e) {
            return $this->error($e->getError());
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    public function approvalLogs(int $id): Json
    {
        try {
            $receipt = $this->entity->findReceipt($id);
            if (!$this->canAccessReceipt($receipt, $this->user())) {
                return $this->error('无权查看该收款记录');
            }

            return $this->success($this->entity->approvalLogs($id));
        } catch (\Throwable $e) {
            return $this->error($e->getMessage());
        }
    }

    protected function canAccessReceipt(FactoryReceipt $receipt, mixed $user): bool
    {
        if (!$user || !method_exists($user, 'isDealer') || !$user->isDealer()) {
            return true;
        }

        return method_exists($user, 'dealerId') && $user->dealerId() && (int)$receipt->dealer_id === $user->dealerId();
    }

}
