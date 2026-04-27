<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;


class Dynamic implements OptionInterface
{
    public function get()
    {
        $params = request()->param();
        $table = $params['table'];
        $valueField = $params['valueField'];
        $labelField = $params['labelField'];
        $orderField = $params['orderField'] ?? 'sort';
        $orderDirection = $params['orderDirection'] ?? 'desc';
        $where = $params['where'] ?? [];

        // 将字符串转换为大驼峰命名，并构造完整的模型类名
        $modelName = $this->convertToCamelCase($table);
        $modelClass = 'app\\common\\model\\' . $modelName;

        // 检查模型类是否存在
        if (!class_exists($modelClass)) {
            throw new \app\common\exceptions\FailedException("模型 {$modelClass} 不存在，请检查表名 {$table} 是否正确");
        }

        return app($modelClass)
            ->field([$labelField . ' as label', $valueField . ' as value', $valueField])
            ->order($orderField, $orderDirection)
            ->where($where)
            ->select();
    }

    /**
     * 将字符串转换为大驼峰命名
     */
    private function convertToCamelCase(string $string): string
    {
        // 将下划线或短横线分隔的字符串转换为驼峰命名
        $parts = preg_split('/[-_]/', $string);
        $camelCase = '';

        foreach ($parts as $part) {
            $camelCase .= ucfirst(strtolower($part));
        }

        return $camelCase;
    }
}
