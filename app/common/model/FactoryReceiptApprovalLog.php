<?php

namespace app\common\model;

use app\common\enums\FactoryReceiptStatusEnum;
use app\common\support\AndyModel;
use think\model\relation\BelongsTo;

class FactoryReceiptApprovalLog extends AndyModel
{
    public const ACTION_CONFIRM = 'confirm';
    public const ACTION_REJECT = 'reject';
    public const ACTION_SUBMIT = 'submit';

    protected array $append = ['action_label', 'from_status_label', 'to_status_label'];

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_receipt_approval_log',
            'field' => [
                'id',
                'receipt_id',
                'approval_round',
                'action',
                'from_status',
                'to_status',
                'operator_id',
                'operator_name',
                'remark',
                'receipt_snapshot',
                'created_at',
                'updated_at',
                'deleted_at',
            ],
            'sortField' => 'id',
            'sortDesc' => false,
        ];
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(FactoryReceipt::class, 'receipt_id', 'id');
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_id', 'id');
    }

    public function setReceiptSnapshotAttr($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;
    }

    public function getReceiptSnapshotAttr($value): array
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

    public function getActionLabelAttr($value, $data): string
    {
        return self::actionOptions()[(string)($data['action'] ?? '')] ?? '';
    }

    public function getFromStatusLabelAttr($value, $data): string
    {
        return FactoryReceiptStatusEnum::tryFrom((string)($data['from_status'] ?? ''))?->label() ?? '';
    }

    public function getToStatusLabelAttr($value, $data): string
    {
        return FactoryReceiptStatusEnum::tryFrom((string)($data['to_status'] ?? ''))?->label() ?? '';
    }

    public static function actionOptions(): array
    {
        return [
            self::ACTION_SUBMIT => '提交',
            self::ACTION_CONFIRM => '确认',
            self::ACTION_REJECT => '退回',
        ];
    }
}
