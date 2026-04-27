<?php

namespace app\common\model;

use app\common\support\AndyModel;
use app\common\support\model\WithDistrict;

class Dealer extends AndyModel
{
    use WithDistrict;

    /**
     * 追加地区路径文本
     *
     * @var array
     */
    protected array $append = ['district_label'];

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'factory_dealer',
            'field' => [
                'id',
                'dealer_name',
                'province_id',
                'city_id',
                'district_id',
                'address',
                'contact_name',
                'contact_mobile',
                'expected_station',
                'is_nature',
                'status',
                'remark',
                'created_at',
                'updated_at',
                'deleted_at',
                'creator_id',
            ],
            'searchable' => [
                'dealer_name' => 'like',
                'contact_mobile' => 'like',
                'expected_station' => 'like',
                'is_nature' => '=',
                'status' => '=',
                'province_id' => '=',
                'city_id' => '=',
                'district_id' => '=',
            ],
            'sortField' => 'id',
            'sortDesc' => true,
        ];
    }

    public static function onBeforeInsert($model): void
    {
        $model->fillRegion();
    }

    public static function onBeforeUpdate($model): void
    {
        $model->fillRegion();
    }

    /**
     * 获取省市区路径名称
     */
    public function getDistrictLabelAttr($value, $data): string
    {
        $districtId = (int)($data['district_id'] ?? 0);
        if (!$districtId) {
            return '';
        }

        return $this->getDistrictLabel($districtId);
    }

    /**
     * 根据末级区划填充省市ID
     */
    protected function fillRegion(): void
    {
        $districtId = (int)($this->district_id ?? 0);
        if (!$districtId) {
            $this->province_id = 0;
            $this->city_id = 0;
            return;
        }

        [$this->province_id, $this->city_id, $this->district_id] = $this->fillRegionByDistrict($districtId);
    }
}
