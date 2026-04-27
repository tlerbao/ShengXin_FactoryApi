<?php

use app\common\enums\OrderStatusEnum as S;

return [
    /**
     * 状态流转映射（从枚举类迁移至此）
     * 注：状态展示顺序按枚举类定义顺序，无需额外配置
     */
    'transitions' => [
        S::DRAFT->value => [S::SUBMITTED->value],
        S::SUBMITTED->value => [S::ACCEPTED->value, S::REJECTED->value, S::CANCELED->value],
        S::ACCEPTED->value => [S::SPLIT->value, S::CANCELED->value],
        S::SPLIT->value => [S::QUOTED->value, S::CANCELED->value],
        S::QUOTED->value => [S::PAID->value, S::REJECTED->value, S::CANCELED->value],
        S::PAID->value => [S::MATERIAL_PURCHASE->value, S::CANCELED->value],
        S::MATERIAL_PURCHASE->value => [S::MATERIAL_IN->value, S::CANCELED->value],
        S::MATERIAL_IN->value => [S::CUTTING->value, S::CANCELED->value],
        S::CUTTING->value => [S::EDGING->value, S::CANCELED->value],
        S::EDGING->value => [S::DRILLING->value, S::CANCELED->value],
        S::DRILLING->value => [S::CARPENTRY->value, S::CANCELED->value],
        S::CARPENTRY->value => [S::QA->value, S::CANCELED->value],
        S::QA->value => [S::WAREHOUSE->value, S::REJECTED->value, S::CANCELED->value],
        S::WAREHOUSE->value => [S::SHIPPED->value, S::CANCELED->value],
        S::SHIPPED->value => [S::DONE->value, S::CANCELED->value],
        S::REJECTED->value => [S::SUBMITTED->value, S::CANCELED->value],
        S::CANCELED->value => [],
        S::DONE->value => [],
    ],

    /**
     * 节点字段与附件配置
     */
    'stage_rules' => [
        S::SPLIT->value => [
            'fields' => [
                ['name' => 'split_operator', 'label' => '拆单人', 'type' => 'input'],
            ],
            'attachment' => ['require' => false],
        ],
        S::QUOTED->value => [
            'fields' => [],
            'attachment' => ['require' => false],
        ],
        S::PAID->value => [
            'fields' => [],
            'attachment' => ['require' => false],
        ],
        S::MATERIAL_PURCHASE->value => [
            'fields' => [],
            'attachment' => ['require' => false],
        ],
        S::MATERIAL_IN->value => [
            'fields' => [],
            'attachment' => ['require' => false],
        ],
        S::QA->value => [
            'fields' => [],
            'attachment' => ['require' => false],
        ],
        S::SHIPPED->value => [
            'fields' => [
                ['name' => 'logistics_no', 'label' => '物流单号', 'type' => 'input', 'required' => false],
            ],
            'attachment' => ['require' => false],
        ],
    ],
];
