<?php

namespace app\common\enums;

/**
 * 工厂订单状态枚举（字符串类型）
 */
enum OrderStatusEnum: string
{
    /**
     * 草稿
     */
    case DRAFT = 'draft';

    /**
     * 已提交
     */
    case SUBMITTED = 'submitted';

    /**
     * 已接单
     */
    case ACCEPTED = 'accepted';

    /**
     * 拆单中
     */
    case SPLIT = 'split';

    /**
     * 已报价
     */
    case QUOTED = 'quoted';

    /**
     * 已收款
     */
    case PAID = 'paid';

    /**
     * 采购材料
     */
    case MATERIAL_PURCHASE = 'material_purchase';

    /**
     * 材料入库
     */
    case MATERIAL_IN = 'material_in';

    /**
     * 开料
     */
    case CUTTING = 'cutting';

    /**
     * 封边
     */
    case EDGING = 'edging';

    /**
     * 六面钻
     */
    case DRILLING = 'drilling';

    /**
     * 木工
     */
    case CARPENTRY = 'carpentry';

    /**
     * 质检
     */
    case QA = 'qa';

    /**
     * 入库
     */
    case WAREHOUSE = 'warehouse';

    /**
     * 发货
     */
    case SHIPPED = 'shipped';

    /**
     * 完成
     */
    case DONE = 'done';

    /**
     * 驳回
     */
    case REJECTED = 'rejected';

    /**
     * 取消
     */
    case CANCELED = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => '草稿',
            self::SUBMITTED => '已提交',
            self::ACCEPTED => '已接单',
            self::SPLIT => '拆单中',
            self::QUOTED => '已报价',
            self::PAID => '已收款',
            self::MATERIAL_PURCHASE => '采购材料',
            self::MATERIAL_IN => '材料入库',
            self::CUTTING => '开料',
            self::EDGING => '封边',
            self::DRILLING => '六面钻',
            self::CARPENTRY => '木工',
            self::QA => '质检',
            self::WAREHOUSE => '入库',
            self::SHIPPED => '发货',
            self::DONE => '完成',
            self::REJECTED => '驳回',
            self::CANCELED => '取消',
        };
    }

    public function value(): string
    {
        return $this->value;
    }

    /**
     * 是否终态
     */
    public static function isTerminal(string $status): bool
    {
        return in_array($status, [self::DONE->value, self::CANCELED->value], true);
    }
}
