<?php

namespace app\common\controller\options;

use app\common\model\FactoryReceipt;

class FactoryReceiptPaymentMethod implements OptionInterface
{
    public function get(): array
    {
        $options = [];
        foreach (FactoryReceipt::paymentMethodOptions() as $value => $label) {
            $options[] = [
                'label' => $label,
                'type' => 'info',
                'value' => $value,
            ];
        }

        return $options;
    }
}
