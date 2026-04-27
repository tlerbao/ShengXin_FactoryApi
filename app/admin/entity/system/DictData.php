<?php

namespace app\admin\entity\system;

use app\common\support\AndyEntity;
use think\facade\Cache;

class DictData extends AndyEntity
{
    // * 缓存过期时间（秒），默认10分钟
    protected const CACHE_EXPIRE = 600;

    // * 所有字典数据的缓存键
    protected const ALL_DICT_CACHE_KEY = 'dict_data:all';

    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
        ];
    }

    /**
     * 获取字典数据（带缓存）
     * 优先从缓存读取，没有缓存就实际查询数据库
     * 
     * @param string $code 字典代码
     * @param string $field 字段，默认 'id,label,value'
     * @param int|null $expire 缓存过期时间，默认使用类常量
     * @return array 字典数据
     */
    public static function getDictData(string $code, string $field = 'id,label,value', ?int $expire = null): array
    {
        // * 尝试从缓存获取所有字典数据
        $allDictData = self::getAllDictData();

        if ($allDictData !== null && isset($allDictData[$code])) {
            // * 缓存命中，从缓存中提取指定字段的数据
            $cachedData = $allDictData[$code];
            return self::extractFields($cachedData, $field);
        }

        return [];
    }

    /**
     * 获取字典标签
     * 
     * @param string $code 字典编码
     * @param mixed $value 字典值
     * @return string 对应的标签名
     */
    public static function getDictDataLabel(string $code, $value): string
    {
        $allDictData = self::getAllDictData();

        if (isset($allDictData[$code])) {
            foreach ($allDictData[$code] as $item) {
                if ((string)$item['value'] === (string)$value) {
                    return $item['label'];
                }
            }
        }

        return '';
    }

    /**
     * 获取字典值
     * 
     * @param string $code 字典编码
     * @param string $label 字典标签
     * @return mixed 对应的值
     */
    public static function getDictDataValue(string $code, string $label)
    {
        $allDictData = self::getAllDictData();

        if (isset($allDictData[$code])) {
            foreach ($allDictData[$code] as $item) {
                if ($item['label'] === $label) {
                    return $item['value'];
                }
            }
        }

        return null;
    }

    /**
     * 缓存所有字典数据
     * 
     * @param int|null $expire 缓存过期时间
     * @return array 所有字典数据
     */
    protected static function cacheAllDictData(?int $expire = null): array
    {
        $expire = $expire ?? self::CACHE_EXPIRE;

        // * 从数据库查询所有字典数据
        $allData = self::order('sort', 'asc')->select()->toArray();

        // * 按字典代码分组
        $groupedData = [];
        foreach ($allData as $item) {
            $code = $item['code'];
            if (!isset($groupedData[$code])) {
                $groupedData[$code] = [];
            }
            $groupedData[$code][] = $item;
        }

        // * 将分组后的数据存入缓存
        Cache::set(self::ALL_DICT_CACHE_KEY, $groupedData, $expire);

        return $groupedData;
    }

    /**
     * 从字典数据中提取指定字段
     * 
     * @param array $dictData 字典数据
     * @param string $field 字段
     * @return array 提取后的数据
     */
    protected static function extractFields(array $dictData, string $field): array
    {
        if (empty($dictData)) {
            return [];
        }

        $fields = explode(',', $field);
        $fields = array_map('trim', $fields);

        // * 如果只有一个字段，返回该字段的值数组
        if (count($fields) === 1) {
            $singleField = $fields[0];
            return array_column($dictData, $singleField);
        }

        // * 如果多个字段，返回包含指定字段的数组
        $result = [];
        foreach ($dictData as $item) {
            $extracted = [];
            foreach ($fields as $fieldName) {
                if (isset($item[$fieldName])) {
                    $extracted[$fieldName] = $item[$fieldName];
                }
            }
            if (!empty($extracted)) {
                $result[] = $extracted;
            }
        }

        return $result;
    }

    /**
     * 清除所有字典数据缓存
     * 
     * @return bool 是否成功清除
     */
    public static function clearAllCache(): bool
    {
        return Cache::delete(self::ALL_DICT_CACHE_KEY);
    }

    /**
     * 刷新所有字典数据缓存
     * 先清除缓存，然后重新查询并缓存
     * 
     * @param int|null $expire 缓存过期时间
     * @return array 所有字典数据
     */
    public static function refreshAllCache(?int $expire = null): array
    {
        // * 先清除缓存
        self::clearAllCache();

        // * 重新查询并缓存
        return self::cacheAllDictData($expire);
    }

    /**
     * 更新指定编码的字典数据缓存
     * 当字典数据发生变化时调用此方法
     * 
     * @param string $code 字典编码
     * @return bool 是否成功更新
     */
    public static function updateDictDataInCache(string $code): bool
    {
        try {
            // * 获取当前缓存数据
            $allDictData = Cache::get(self::ALL_DICT_CACHE_KEY) ?: [];

            // * 查询最新的字典数据
            $dictData = self::where('code', $code)
                ->order('sort', 'asc')
                ->select()
                ->toArray();

            // * 更新或删除缓存
            if (empty($dictData)) {
                unset($allDictData[$code]);
            } else {
                $allDictData[$code] = $dictData;
            }

            // * 重新设置缓存
            Cache::set(self::ALL_DICT_CACHE_KEY, $allDictData, self::CACHE_EXPIRE);

            return true;
        } catch (\Exception $e) {
            // * 记录错误日志
            \think\facade\Log::error("更新字典缓存失败: {$code}, 错误: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 获取字典数据（不带缓存，直接查询数据库）
     * 
     * @param string $code 字典代码
     * @param string $field 字段，默认 'id,label,value'
     * @return array 字典数据
     */
    public static function getDictDataDirect(string $code, string $field = 'id,label,value'): array
    {
        return self::where('code', $code)
            ->order('sort', 'asc')
            ->column($field);
    }

    /**
     * 获取所有字典数据（带缓存）
     * 
     * @param int|null $expire 缓存过期时间
     * @return array 所有字典数据
     */
    public static function getAllDictData(?int $expire = null): array
    {
        // * 尝试从缓存获取
        $cachedData = Cache::get(self::ALL_DICT_CACHE_KEY);

        if ($cachedData !== null) {
            return $cachedData;
        }

        // * 缓存未命中，从数据库查询并缓存
        return self::cacheAllDictData($expire);
    }

    /**
     * 获取字典数据选项（用于下拉选择等）
     * 
     * @param string $code 字典代码
     * @param string $labelField 标签字段，默认 'label'
     * @param string $valueField 值字段，默认 'value'
     * @return array 选项数组 [value => label]
     */
    public static function getDictOptions(string $code, string $labelField = 'label', string $valueField = 'value'): array
    {
        $data = self::getDictData($code, "{$labelField},{$valueField}");

        $options = [];
        foreach ($data as $item) {
            if (isset($item[$valueField]) && isset($item[$labelField])) {
                $options[$item[$valueField]] = $item[$labelField];
            }
        }

        return $options;
    }

    /**
     * 批量更新多个字典的缓存
     * 
     * @param array $codes 字典代码数组
     * @return array 更新结果
     */
    public static function batchUpdateCache(array $codes): array
    {
        $results = [];

        foreach ($codes as $code) {
            $results[$code] = self::updateDictDataInCache($code);
        }

        return $results;
    }
}
