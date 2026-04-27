<?php

namespace app\common\controller\options;

use app\common\enums\FactoryReceiptStatusEnum;

class FactoryReceiptStatus implements OptionInterface
{
    public function get(): array
    {
        $typeMap = [
            FactoryReceiptStatusEnum::DRAFT->value => 'info',
            FactoryReceiptStatusEnum::PENDING->value => 'warning',
            FactoryReceiptStatusEnum::CONFIRMED->value => 'success',
        ];

        return array_map(static fn (FactoryReceiptStatusEnum $case) => [
            'label' => $case->label(),
            'type' => $typeMap[$case->value] ?? 'info',
            'value' => $case->value,
        ], FactoryReceiptStatusEnum::cases());
    }
}
