<?php

namespace app\admin\entity\develop;

use app\common\support\AndyEntity;
use think\facade\Db;

class GeneratorTable extends AndyEntity
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'isPaginate' => true
        ];
    }

    /**
     * 获取数据库表结构信息
     */
    public function getDatabaseTableInfo(string $tableName): array
    {
        // 获取表信息
        $tableInfo = Db::query("SHOW TABLE STATUS WHERE Name = ?", [$tableName]);
        if (empty($tableInfo)) {
            throw new \Exception("表 {$tableName} 不存在");
        }

        // 获取字段信息
        $columns = Db::query("SHOW FULL COLUMNS FROM `{$tableName}`");

        return [
            'table_info' => $tableInfo[0] ?? [],
            'columns' => $columns,
        ];
    }

    /**
     * 获取所有数据库表列表
     */
    public function getDatabaseTables(): array
    {
        $tables = Db::query("SHOW TABLE STATUS");

        return array_map(function ($table) {
            return [
                'name' => $table['Name'],
                'comment' => $table['Comment'],
                'engine' => $table['Engine'],
                'rows' => $table['Rows'],
                'data_length' => $table['Data_length'],
                'create_time' => $table['Create_time'],
            ];
        }, $tables);
    }

    /**
     * 解析字段类型到表单组件映射
     */
    public function parseColumnToFormComponent(string $columnType, string $columnName): string
    {
        $columnType = strtolower($columnType);

        // 根据字段名推测组件类型
        if (strpos($columnName, 'password') !== false) {
            return 'InputPassword';
        }
        if (strpos($columnName, 'email') !== false) {
            return 'Input'; // 可以加email验证
        }
        if (strpos($columnName, 'phone') !== false || strpos($columnName, 'mobile') !== false) {
            return 'Input'; // 可以加手机号验证
        }
        if (strpos($columnName, 'url') !== false || strpos($columnName, 'link') !== false) {
            return 'Input'; // 可以加URL验证
        }
        if (strpos($columnName, 'avatar') !== false || strpos($columnName, 'image') !== false || strpos($columnName, 'img') !== false || strpos($columnName, 'logo') !== false) {
            return 'UploadImg';
        }
        if (strpos($columnName, 'file') !== false || strpos($columnName, 'attachment') !== false) {
            return 'Upload';
        }
        if (strpos($columnName, 'content') !== false || strpos($columnName, 'description') !== false || strpos($columnName, 'remark') !== false) {
            return 'Input'; // textarea
        }
        if (strpos($columnName, 'status') !== false) {
            return 'RadioGroup';
        }
        if (strpos($columnName, 'type') !== false || strpos($columnName, 'category') !== false) {
            return 'Select';
        }

        // 根据数据类型推测组件类型
        if (strpos($columnType, 'int') !== false) {
            return 'InputNumber';
        }
        if (strpos($columnType, 'decimal') !== false || strpos($columnType, 'float') !== false || strpos($columnType, 'double') !== false) {
            return 'InputNumber';
        }
        if (strpos($columnType, 'text') !== false || strpos($columnType, 'longtext') !== false) {
            return 'Input'; // textarea
        }
        if (strpos($columnType, 'date') !== false || strpos($columnType, 'time') !== false || strpos($columnType, 'timestamp') !== false) {
            return 'DatePicker';
        }
        if (strpos($columnType, 'enum') !== false) {
            return 'Select';
        }
        if (strpos($columnType, 'boolean') !== false || strpos($columnType, 'tinyint(1)') !== false) {
            return 'Switch';
        }

        return 'Input'; // 默认文本框
    }

    /**
     * 解析字段查询类型
     */
    public function parseColumnToSearchType(string $columnType, string $columnName): ?string
    {
        $columnType = strtolower($columnType);

        // 常见的搜索字段
        if (strpos($columnName, 'name') !== false || strpos($columnName, 'title') !== false) {
            return 'like';
        }
        if (strpos($columnName, 'status') !== false || strpos($columnName, 'type') !== false) {
            return '=';
        }
        if (strpos($columnName, 'time') !== false || strpos($columnName, 'date') !== false) {
            return 'between';
        }
        if (strpos($columnType, 'int') !== false) {
            return '=';
        }
        if (strpos($columnType, 'varchar') !== false || strpos($columnType, 'text') !== false) {
            return 'like';
        }

        return null; // 不作为搜索条件
    }
}
