<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\support\model\DataRangScopeTrait;
use think\model\relation\BelongsTo;
use app\common\model\User;
use app\common\model\ApprovalInstance;
use app\common\model\Contract;
use app\common\model\Project;

class Receivable extends AndyModel
{
    use DataRangScopeTrait;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'crm_receivable',
            'field' => [
                'id',
                'receivable_no',
                'customer_id',
                'business_type',
                'business_id',
                'amount',
                'received_amount',
                'payment_type',
                'payment_channel',
                'payment_method',
                'bank_info',
                'transaction_no',
                'received_at',
                'confirmed_at',
                'voucher_images',
                'approval_instance_id',
                'approval_status',
                'finance_status',
                'remark',
                'finance_remark',
                'status',
                'created_at',
                'updated_at',
                'deleted_at',
                'creator_id',
                'confirmer_id',
            ],
            'searchable' => [
                'receivable_no' => 'like',
                'customer_id' => '=',
                'business_type' => '=',
                'business_id' => '=',
                'payment_type' => '=',
                'payment_channel' => '=',
                'payment_method' => '=',
                'approval_status' => '=',
                'finance_status' => '=',
                'status' => '=',
                'creator_id' => '=',
            ],
        ];
    }

    /**
     * 关联客户
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    /**
     * 关联创建人
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }

    /**
     * 关联财务确认人
     */
    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmer_id', 'id');
    }

    /**
     * 关联审批实例
     */
    public function approvalInstance(): BelongsTo
    {
        return $this->belongsTo(ApprovalInstance::class, 'approval_instance_id', 'id');
    }

    /**
     * 动态关联业务实体
     * 根据 business_type 动态关联不同的业务模型
     */
    public function businessEntity()
    {
        switch ($this->business_type) {
            case 'order':
                // 关联订单模型（如果存在）
                return $this->belongsTo(Order::class, 'business_id', 'id');
            case 'contract':
                // 关联合同模型（如果存在）
                // return $this->belongsTo(Contract::class, 'business_id', 'id');
            case 'project':
                // 关联项目模型（如果存在）
                // return $this->belongsTo(Project::class, 'business_id', 'id');
            default:
                return null;
        }
    }

    /**
     * 获取收款类型文本
     */
    public function getPaymentTypeTextAttr($value, $data)
    {
        $types = [
            'deposit' => '订金',
            'contract_payment' => '合同款',
            'final_payment' => '尾款',
            'refund' => '退款',
        ];
        return $types[$data['payment_type']] ?? $data['payment_type'];
    }

    /**
     * 获取收款渠道文本
     */
    public function getPaymentChannelTextAttr($value, $data)
    {
        $channels = [
            'offline' => '到店',
            'online' => '线上',
            'bank_transfer' => '银行转账',
        ];
        return $channels[$data['payment_channel']] ?? $data['payment_channel'];
    }

    /**
     * 获取收款方式文本
     */
    public function getPaymentMethodTextAttr($value, $data)
    {
        $methods = [
            'wechat' => '微信',
            'alipay' => '支付宝',
            'bank_card' => '银行卡',
            'cash' => '现金',
        ];
        return $methods[$data['payment_method']] ?? $data['payment_method'];
    }

    /**
     * 获取审批状态文本
     */
    public function getApprovalStatusTextAttr($value, $data)
    {
        $statuses = [
            'draft' => '草稿',
            'pending' => '待审批',
            'approved' => '已通过',
            'rejected' => '已拒绝',
            'cancelled' => '已取消',
        ];
        return $statuses[$data['approval_status']] ?? $data['approval_status'];
    }

    /**
     * 获取财务状态文本
     */
    public function getFinanceStatusTextAttr($value, $data)
    {
        $statuses = [
            'pending' => '待确认',
            'confirmed' => '已确认',
            'reconciled' => '已对账',
            'exception' => '异常',
        ];
        return $statuses[$data['finance_status']] ?? $data['finance_status'];
    }

    /**
     * 获取状态文本
     */
    public function getStatusTextAttr($value, $data)
    {
        $statuses = [
            0 => '正常',
            1 => '作废',
        ];
        return $statuses[$data['status']] ?? '未知';
    }

    /**
     * 收款单号修改器 - 自动生成收款单号
     */
    public function setReceivableNoAttr($value)
    {
        // 如果已经有值，直接返回
        if (!empty($value)) {
            return $value;
        }

        // 自动生成收款单号
        return $this->generateReceivableNo();
    }

    /**
     * 生成收款单号
     */
    protected function generateReceivableNo(): string
    {
        $prefix = 'SK';
        $date = date('Ymd');

        // 获取今日最大序号
        $maxNo = static::where('receivable_no', 'like', $prefix . $date . '%')
            ->max('receivable_no');

        if ($maxNo) {
            $sequence = intval(substr($maxNo, -4)) + 1;
        } else {
            $sequence = 1;
        }

        return $prefix . $date . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * 银行信息JSON处理
     */
    public function setBankInfoAttr($value)
    {
        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getBankInfoAttr($value)
    {
        return $value ? json_decode($value, true) : null;
    }

    /**
     * 模型事件 - 创建前自动设置默认值
     */
    public static function onBeforeInsert($model)
    {
        // 设置默认状态
        if (!isset($model->approval_status)) {
            $model->approval_status = 'draft';
        }
        if (!isset($model->finance_status)) {
            $model->finance_status = 'pending';
        }

        // 处理收款时间
        if (isset($model->received_at) && is_string($model->received_at)) {
            $model->received_at = strtotime($model->received_at);
        }
    }
}
