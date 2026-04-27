<?php

namespace app\common\support\model;

use app\common\model\District as DistrictModel;

/**
 * 行政区划通用能力：链路、名称、冗余填充
 */
trait WithDistrict
{
    /**
     * 获取省市区链路（根→末级）
     */
    protected function getDistrictChain(int $districtId): array
    {
        if ($districtId <= 0) {
            return [];
        }

        static $cache = [];
        if (isset($cache[$districtId])) {
            return $cache[$districtId];
        }

        $districtModel = new DistrictModel();
        $node = $districtModel->where('id', $districtId)
            ->field(['id', 'name', 'parent_id', 'path_ids'])
            ->find();

        if (empty($node)) {
            return [];
        }

        $node = $node->toArray();
        $ids = $this->splitPathIds((string)($node['path_ids'] ?? ''));
        if (empty($ids)) {
            $ids = [$districtId];
        }

        $order = implode(',', $ids);
        $chain = $districtModel->whereIn('id', $ids)
            ->field(['id', 'name', 'parent_id', 'full_name'])
            ->orderRaw('FIELD(id, ' . $order . ')')
            ->select()
            ->toArray();

        return $cache[$districtId] = $chain;
    }

    /**
     * 获取地区全路径文本，优先使用 full_name
     */
    protected function getDistrictLabel(int $districtId): string
    {
        if ($districtId <= 0) {
            return '';
        }

        $districtModel = new DistrictModel();
        $fullName = (string)$districtModel->where('id', $districtId)->value('full_name');
        if ($fullName !== '') {
            return $fullName;
        }

        $chain = $this->getDistrictChain($districtId);
        if (empty($chain)) {
            return '';
        }

        return implode(' / ', array_column($chain, 'name'));
    }

    /**
     * 根据末级 ID 计算冗余的省/市/区 ID
     */
    protected function fillRegionByDistrict(int $districtId): array
    {
        $chain = $this->getDistrictChain($districtId);
        if (empty($chain)) {
            return [0, 0, 0];
        }

        $provinceId = $chain[0]['id'] ?? 0;
        $cityId = $chain[1]['id'] ?? 0;
        $district = $chain[2]['id'] ?? end($chain)['id'] ?? 0;

        return [$provinceId, $cityId, $district];
    }

    protected function splitPathIds(string $path): array
    {
        return array_values(array_filter(array_map('intval', explode('/', $path)), fn ($val) => $val > 0));
    }
}
