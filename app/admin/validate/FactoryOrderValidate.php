<?php

namespace app\admin\validate;

use app\common\enums\OrderStatusEnum;
use app\common\model\FactoryOrder;
use think\Validate;

class FactoryOrderValidate extends Validate
{
    /**
     * 验证规则
     *
     * @var array
     */
    protected $rule = [
        'id|订单ID' => 'integer|checkOwner',
        'customer_name|客户名称' => 'require|max:50',
        'status|状态' => 'number',
        'attachments|附件列表' => 'array',
    ];

    /**
     * 错误提示
     *
     * @var array
     */
    protected $message = [
        'customer_name.require' => '客户名称不能为空',
    ];

    /**
     * 验证场景
     *
     * @var array
     */
    protected $scene = [
        'create' => ['customer_name', 'status', 'attachments'],
        'update' => ['id', 'customer_name', 'status', 'attachments'],
    ];

    public function __construct()
    {
        parent::__construct();
        // 将状态限定为枚举值
        $this->rule['status|状态'] = sprintf(
            'number|in:%s',
            implode(',', array_column(OrderStatusEnum::cases(), 'value'))
        );
    }

    /**
     * 经销商只能操作自己的订单（早期拦截），管理员不受限
     */
    protected function checkOwner($value, $rule, $data)
    {
        if (empty($value)) {
            return true;
        }

        $order = FactoryOrder::where('id', (int)$value)->find();
        if (!$order) {
            return '订单不存在';
        }

        $request = app()->has('request') ? app()->make('request') : null;
        $user = $request?->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                return '经销商账号未绑定经销商';
            }
            if ($order->dealer_id !== $user->dealerId()) {
                return '无权操作该订单';
            }
        }

        return true;
    }
}
