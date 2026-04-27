<?php

namespace app\common\model;

use app\common\enums\OrderStatusEnum;
use app\common\support\AndyModel;
use app\common\model\Dealer;

class FactoryOrder extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_order',
            'field' => [
                'id',
                'order_no',
                'dealer_id',
                'customer_name',
                'customer_mobile',
                'customer_address',
                'status',
                'total_amount',
                'currency',
                'expected_delivery_at',
                'remark',
                'created_at',
                'updated_at',
                'deleted_at',
                'creator_id',
            ],
            'searchable' => [
                'order_no' => 'like',
                'dealer_id' => '=',
                'status' => '=',
                'customer_name' => 'like',
                'customer_mobile' => 'like',
            ],
            'sortField' => 'id',
            'sortDesc' => true,
        ];
    }

    /**
     * 类型转换
     */
    protected $type = [
        'total_amount' => 'float',
    ];

    protected array $append = ['status_label', 'expected_delivery_at', 'dealer_name'];

    /**
     * 插入前处理
     */
    public static function onBeforeInsert($model): void
    {
        if (empty($model->order_no)) {
            $model->order_no = self::generateOrderNo();
        }

        // 初始状态默认草稿
        if (empty($model->status)) {
            $model->status = OrderStatusEnum::DRAFT->value;
        }
    }

    /**
     * 附件关联 
     */
    public function attachments()
    {
        return $this->hasMany(FactoryOrderAttachment::class, 'order_id');
    }

    /**
     * 经销商关联
     */
    public function dealer()
    {
        return $this->belongsTo(Dealer::class, 'dealer_id');
    }


    /**
     * 经销商 ID 修改器：缺省时自动回填当前经销商
     */
    public function setDealerIdAttr($value)
    {
        if (!empty($value)) {
            return $value;
        }

        $user = request()->user;
        if ($user->isDealer()) {
            if (!$user->dealerId()) {
                throw new \RuntimeException('经销商账号未绑定经销商');
            }
            return $user->dealerId();
        }

        return $value;
    }

    /**
     * 生成订单号
     */
    protected static function generateOrderNo(): string
    {
        // 短号：FO + yymmdd + 6位随机
        return 'FO' . date('ymd') . mt_rand(100000, 999999);
    }



    /**
     * 状态中文
     */
    public function getStatusLabelAttr($value, $data): string
    {
        $status = (int)($data['status'] ?? 0);
        return OrderStatusEnum::tryFrom($status)?->label() ?? '';
    }

    /**
     * 经销商名称
     */
    public function getDealerNameAttr($value, $data): string
    {
        return (string)($this->dealer->dealer_name ?? '');
    }
}
