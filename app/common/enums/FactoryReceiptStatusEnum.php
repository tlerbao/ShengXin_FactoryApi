<?php

namespace app\common\enums;

/**
 * 工厂收款状态枚举
 */
enum FactoryReceiptStatusEnum: string
{
    /**
     * 草稿
     */
    case DRAFT = 'draft';

    /**
     * 待总部确认
     */
    case PENDING = 'pending';

    /**
     * 已确认
     */
    case CONFIRMED = 'confirmed';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => '草稿',
            self::PENDING => '待确认',
            self::CONFIRMED => '已确认',
        };
    }
}
