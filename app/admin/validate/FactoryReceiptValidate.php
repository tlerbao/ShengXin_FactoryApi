<?php

namespace app\admin\validate;

use app\common\model\Dealer;
use app\common\model\FactoryReceipt;
use think\Validate;

class FactoryReceiptValidate extends Validate
{
    protected $rule = [
        'id|收款ID' => 'integer|checkOwner',
        'dealer_id|经销商' => 'integer|checkDealer',
        'amount|收款金额' => 'require|float|gt:0',
        'receipt_date|收款日期' => 'require|date',
        'payment_method|收款方式' => 'require|in:cash,wechat,alipay,bank_transfer,other',
        'transaction_no|流水号' => 'max:100',
        'voucher_images|凭证图片' => 'require|array|checkVoucherImages',
        'remark|备注' => 'max:500',
        'confirm_remark|确认备注' => 'max:500',
        'approval_round|审批轮次' => 'require|integer|gt:0',
    ];

    protected $message = [
        'amount.require' => '请输入收款金额',
        'amount.gt' => '收款金额必须大于0',
        'receipt_date.require' => '请选择收款日期',
        'payment_method.require' => '请选择收款方式',
        'voucher_images.require' => '请上传凭证图片',
    ];

    protected $scene = [
        'create' => ['dealer_id', 'amount', 'receipt_date', 'payment_method', 'transaction_no', 'voucher_images', 'remark'],
        'update' => ['id', 'dealer_id', 'amount', 'receipt_date', 'payment_method', 'transaction_no', 'voucher_images', 'remark'],
        'submit' => ['id'],
        'confirm' => ['id', 'approval_round', 'confirm_remark'],
        'reject' => ['id', 'approval_round', 'remark'],
    ];

    protected function checkVoucherImages($value, $rule, $data)
    {
        if (!is_array($value) || count($value) === 0) {
            return '请上传凭证图片';
        }

        return true;
    }

    protected function checkDealer($value, $rule, $data)
    {
        $dealer = Dealer::where('id', (int)$value)->where('status', 1)->find();
        if (!$dealer) {
            return '经销商不存在或已禁用';
        }

        $user = request()->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                return '经销商账号未绑定经销商';
            }
            if ((int)$value !== $user->dealerId()) {
                return '无权为其他经销商新增收款';
            }
        }

        return true;
    }

    protected function checkOwner($value, $rule, $data)
    {
        if (empty($value)) {
            return true;
        }

        $receipt = FactoryReceipt::where('id', (int)$value)->find();
        if (!$receipt) {
            return '收款记录不存在';
        }

        $user = request()->user;
        if ($user && method_exists($user, 'isDealer') && $user->isDealer()) {
            if (!method_exists($user, 'dealerId') || !$user->dealerId()) {
                return '经销商账号未绑定经销商';
            }
            if ((int)$receipt->dealer_id !== $user->dealerId()) {
                return '无权操作该收款记录';
            }
        }

        return true;
    }
}
