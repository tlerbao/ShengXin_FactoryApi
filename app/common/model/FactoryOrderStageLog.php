<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\model\User;

class FactoryOrderStageLog extends AndyModel
{
    /**
     * 附加操作人姓名
     */
    protected array $append = ['operator_name'];

    protected $json = ['payload'];

    protected $jsonAssoc = true;

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_order_stage_log',
            'isSoftDelete' => false,
            'field' => [
                'id',
                'order_id',
                'status',
                'remark',
                'payload',
                'operator_id',
                'created_at',
                'updated_at',
            ],
            'isPaginate' => false,
            'sortField' => 'id',
            'sortDesc' => false,
        ];
    }

    /**
     * 操作人姓名
     */
    public function getOperatorNameAttr($value, $data): string
    {
        $operatorId = (int)($data['operator_id'] ?? 0);
        if (!$operatorId) {
            return '';
        }
        static $cache = [];
        if (!array_key_exists($operatorId, $cache)) {
            $cache[$operatorId] = User::where('id', $operatorId)->value('fullname') ?: User::where('id', $operatorId)->value('username') ?: (string)$operatorId;
        }
        return $cache[$operatorId];
    }
}
