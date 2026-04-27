<?php

namespace app\common\model;

use app\common\enums\FactoryReceiptStatusEnum;
use app\common\support\AndyModel;
use think\model\relation\BelongsTo;

class FactoryReceipt extends AndyModel
{
    protected array $append = ['dealer_name', 'status_label', 'payment_method_label', 'creator'];

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_receipt',
            'field' => [
                'id',
                'receipt_no',
                'dealer_id',
                'amount',
                'receipt_date',
                'payment_method',
                'transaction_no',
                'voucher_images',
                'status',
                'remark',
                'confirmed_by',
                'confirmed_at',
                'confirm_remark',
                'approval_round',
                'submitted_by',
                'submitted_at',
                'created_at',
                'updated_at',
                'deleted_at',
                'creator_id',
            ],
            'searchable' => [
                'receipt_no' => 'like',
                'dealer_id' => '=',
                'status' => '=',
                'payment_method' => '=',
            ],
            'sortField' => 'id',
            'sortDesc' => true,
        ];
    }

    public static function onBeforeInsert($model): void
    {
        if (empty($model->receipt_no)) {
            $model->receipt_no = self::generateReceiptNo();
        }

        if (empty($model->status)) {
            $model->status = FactoryReceiptStatusEnum::DRAFT->value;
        }
    }

    public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class, 'dealer_id', 'id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by', 'id');
    }

    public function creatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id', 'id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by', 'id');
    }

    public function approvalLogs()
    {
        return $this->hasMany(FactoryReceiptApprovalLog::class, 'receipt_id', 'id')->order('created_at', 'asc')->order('id', 'asc');
    }

    public function setDealerIdAttr($value): int
    {
        if (!empty($value)) {
            return (int)$value;
        }

        $user = request()->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            return $user->dealerId();
        }

        return 0;
    }

    public function setVoucherImagesAttr($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getVoucherImagesAttr($value): array
    {
        if (empty($value)) {
            return [];
        }

        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string)$value, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function getDealerNameAttr($value, $data): string
    {
        return (string)($this->dealer->dealer_name ?? '');
    }

    public function getStatusLabelAttr($value, $data): string
    {
        $status = (string)($data['status'] ?? '');
        return FactoryReceiptStatusEnum::tryFrom($status)?->label() ?? '';
    }

    public function getPaymentMethodLabelAttr($value, $data): string
    {
        $methods = self::paymentMethodOptions();
        $method = (string)($data['payment_method'] ?? '');
        return $methods[$method] ?? $method;
    }

    public function getCreatorAttr($value, $data): string
    {
        if (!empty($value)) {
            return (string)$value;
        }

        $creator = $this->creatorUser;
        return (string)($creator->fullname ?? $creator->username ?? '');
    }

    public static function paymentMethodOptions(): array
    {
        return [
            'cash' => '现金',
            'wechat' => '微信',
            'alipay' => '支付宝',
            'bank_transfer' => '银行转账',
            'other' => '其他',
        ];
    }

    protected static function generateReceiptNo(): string
    {
        return 'FR' . date('YmdHis') . random_int(100000, 999999);
    }
}
