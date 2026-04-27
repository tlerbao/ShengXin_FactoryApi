<?php

namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use think\Request;
use think\facade\Db;
use think\facade\Config;

class TableDesigner extends AdminController
{
    /**
     * 获取数据库表前缀
     */
    private function getTablePrefix(): string
    {
        return Config::get('database.connections.mysql.prefix', '');
    }

    /**
     * 获取带前缀的表名
     */
    private function getFullTableName(string $tableName): string
    {
        $prefix = $this->getTablePrefix();
        return $prefix . $tableName;
    }

    /**
     * 获取字段类型选项
     */
    public function getFieldTypes()
    {
        $fieldTypes = [
            // 整数类型
            ['label' => '主键 (INT AUTO_INCREMENT)', 'value' => 'INT_PRIMARY', 'category' => 'integer'],
            ['label' => '整数 (INT)', 'value' => 'INT', 'category' => 'integer'],
            ['label' => '大整数 (BIGINT)', 'value' => 'BIGINT', 'category' => 'integer'],
            ['label' => '小整数 (TINYINT)', 'value' => 'TINYINT', 'category' => 'integer'],

            // 字符串类型
            ['label' => '字符串 (VARCHAR)', 'value' => 'VARCHAR', 'category' => 'string'],
            ['label' => '固定字符串 (CHAR)', 'value' => 'CHAR', 'category' => 'string'],
            ['label' => '长文本 (TEXT)', 'value' => 'TEXT', 'category' => 'text'],
            ['label' => '长文本 (LONGTEXT)', 'value' => 'LONGTEXT', 'category' => 'text'],

            // 数值类型
            ['label' => '小数 (DECIMAL)', 'value' => 'DECIMAL', 'category' => 'decimal'],
            ['label' => '浮点数 (DOUBLE)', 'value' => 'DOUBLE', 'category' => 'decimal'],

            // 日期时间类型
            ['label' => '日期时间 (DATETIME)', 'value' => 'DATETIME', 'category' => 'datetime'],
            ['label' => '时间戳 (TIMESTAMP)', 'value' => 'TIMESTAMP', 'category' => 'datetime'],
            ['label' => '日期 (DATE)', 'value' => 'DATE', 'category' => 'datetime'],

            // 其他类型
            ['label' => '布尔值 (TINYINT(1))', 'value' => 'BOOLEAN', 'category' => 'boolean'],
            ['label' => 'JSON', 'value' => 'JSON', 'category' => 'json'],
        ];

        return $this->success(['types' => $fieldTypes]);
    }

    /**
     * 验证表设计
     */
    public function validateTableDesign(Request $request)
    {
        $params = $request->param();
        $tableName = $params['table_name'] ?? '';
        $fields = $params['fields'] ?? [];

        // 验证表名
        if (empty($tableName)) {
            return $this->error('表名不能为空');
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $tableName)) {
            return $this->error('表名格式不正确，只能包含字母、数字和下划线，且不能以数字开头');
        }

        // 检查表是否已存在（使用带前缀的表名）
        try {
            $fullTableName = $this->getFullTableName($tableName);
            $exists = Db::query("SHOW TABLES LIKE '{$fullTableName}'");
            if (!empty($exists)) {
                return $this->error('表名已存在');
            }
        } catch (\Exception $e) {
            return $this->error('表名验证失败：' . $e->getMessage());
        }

        // 验证字段
        if (empty($fields)) {
            return $this->error('至少需要定义一个字段');
        }

        $errors = [];
        $hasId = false;

        foreach ($fields as $index => $field) {
            $fieldName = $field['name'] ?? '';
            $fieldType = $field['type'] ?? '';

            if (empty($fieldName)) {
                $errors[] = "第" . ($index + 1) . "个字段名不能为空";
                continue;
            }

            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $fieldName)) {
                $errors[] = "字段 {$fieldName} 格式不正确";
                continue;
            }

            if (empty($fieldType)) {
                $errors[] = "字段 {$fieldName} 类型不能为空";
                continue;
            }

            if ($fieldType === 'INT_PRIMARY' || $fieldName === 'id') {
                $hasId = true;
            }
        }

        if (!$hasId) {
            $errors[] = "表必须包含一个ID主键字段";
        }

        if (!empty($errors)) {
            return $this->error('验证失败: ' . implode('; ', $errors));
        }

        return $this->success(['message' => '验证通过']);
    }

    /**
     * 创建数据库表
     */
    public function createTable(Request $request)
    {
        $params = $request->param();
        $tableName = $params['table_name'] ?? '';
        $tableComment = $params['table_comment'] ?? '';
        $fields = $params['fields'] ?? [];

        if (empty($tableName) || empty($fields)) {
            return $this->error('参数不完整');
        }

        try {
            $fullTableName = $this->getFullTableName($tableName);
            $sql = $this->buildCreateTableSQL($fullTableName, $tableComment, $fields);

            Db::execute($sql);

            return $this->success([
                'table_name' => $fullTableName,
                'original_table_name' => $tableName,
                'prefix' => $this->getTablePrefix(),
                'message' => '表创建成功',
                'sql' => $sql
            ]);
        } catch (\Exception $e) {
            return $this->error('表创建失败：' . $e->getMessage());
        }
    }

    /**
     * 构建创建表的SQL语句
     */
    private function buildCreateTableSQL(string $tableName, string $tableComment, array $fields): string
    {
        $fieldDefinitions = [];
        $primaryKeys = [];

        foreach ($fields as $field) {
            $fieldName = $field['name'];
            $fieldType = $field['type'];
            $length = $field['length'] ?? null;
            $decimals = $field['decimals'] ?? null;
            $nullable = $field['nullable'] ?? false;
            $defaultValue = $field['default_value'] ?? null;
            $comment = $field['comment'] ?? '';
            $autoIncrement = $field['auto_increment'] ?? false;

            $definition = "`{$fieldName}` ";

            // 构建字段类型
            switch ($fieldType) {
                case 'INT_PRIMARY':
                    $definition .= 'INT NOT NULL AUTO_INCREMENT';
                    $primaryKeys[] = $fieldName;
                    break;
                case 'INT':
                    $len = $length ?: 11;
                    $definition .= "INT({$len})";
                    break;
                case 'BIGINT':
                    $len = $length ?: 20;
                    $definition .= "BIGINT({$len})";
                    break;
                case 'TINYINT':
                    $len = $length ?: 4;
                    $definition .= "TINYINT({$len})";
                    break;
                case 'VARCHAR':
                    $len = $length ?: 255;
                    $definition .= "VARCHAR({$len})";
                    break;
                case 'CHAR':
                    $len = $length ?: 10;
                    $definition .= "CHAR({$len})";
                    break;
                case 'TEXT':
                    $definition .= 'TEXT';
                    break;
                case 'LONGTEXT':
                    $definition .= 'LONGTEXT';
                    break;
                case 'DECIMAL':
                    $precision = $length ?: 10;
                    $scale = $decimals ?: 2;
                    $definition .= "DECIMAL({$precision},{$scale})";
                    break;
                case 'DOUBLE':
                    $len = $length ?: null;
                    if ($len) {
                        $definition .= "DOUBLE({$len})";
                    } else {
                        $definition .= 'DOUBLE';
                    }
                    break;
                case 'DATETIME':
                    $definition .= 'DATETIME';
                    break;
                case 'TIMESTAMP':
                    $definition .= 'TIMESTAMP';
                    break;
                case 'DATE':
                    $definition .= 'DATE';
                    break;
                case 'BOOLEAN':
                    $definition .= 'TINYINT(1)';
                    break;
                case 'JSON':
                    $definition .= 'JSON';
                    break;
            }

            // 添加NULL/NOT NULL
            if ($fieldType !== 'INT_PRIMARY') {
                $definition .= $nullable ? ' NULL' : ' NOT NULL';
            }

            // 添加自增
            if ($autoIncrement && $fieldType !== 'INT_PRIMARY') {
                $definition .= ' AUTO_INCREMENT';
                $primaryKeys[] = $fieldName;
            }

            // 添加默认值
            if ($defaultValue !== null && $defaultValue !== '' && $fieldType !== 'INT_PRIMARY') {
                if (in_array($fieldType, ['VARCHAR', 'CHAR', 'TEXT', 'LONGTEXT', 'DATETIME', 'DATE'])) {
                    $escapedDefaultValue = addslashes($defaultValue);
                    $definition .= " DEFAULT '{$escapedDefaultValue}'";
                } elseif (in_array($fieldType, ['INT', 'BIGINT', 'TINYINT', 'DECIMAL', 'DOUBLE', 'BOOLEAN'])) {
                    // 数值类型，确保是数值格式
                    $numericValue = is_numeric($defaultValue) ? $defaultValue : 0;
                    $definition .= " DEFAULT {$numericValue}";
                } else {
                    $definition .= " DEFAULT {$defaultValue}";
                }
            }

            // 添加注释
            if (!empty($comment)) {
                $escapedComment = addslashes($comment);
                $definition .= " COMMENT '{$escapedComment}'";
            }

            $fieldDefinitions[] = $definition;
        }

        // 添加主键
        if (!empty($primaryKeys)) {
            $fieldDefinitions[] = 'PRIMARY KEY (' . implode(',', array_map(function ($key) {
                return "`{$key}`";
            }, $primaryKeys)) . ')';
        }

        // 构建完整SQL
        $sql = "CREATE TABLE `{$tableName}` (\n";
        $sql .= '  ' . implode(",\n  ", $fieldDefinitions) . "\n";
        $sql .= ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        if (!empty($tableComment)) {
            $escapedTableComment = addslashes($tableComment);
            $sql .= " COMMENT='{$escapedTableComment}'";
        }

        return $sql;
    }

    /**
     * 预览SQL语句
     */
    public function previewSQL(Request $request)
    {
        $params = $request->param();
        $tableName = $params['table_name'] ?? '';
        $tableComment = $params['table_comment'] ?? '';
        $fields = $params['fields'] ?? [];

        if (empty($tableName) || empty($fields)) {
            return $this->error('参数不完整');
        }

        try {
            $fullTableName = $this->getFullTableName($tableName);
            $sql = $this->buildCreateTableSQL($fullTableName, $tableComment, $fields);
            return $this->success([
                'sql' => $sql,
                'table_name' => $fullTableName,
                'original_table_name' => $tableName,
                'prefix' => $this->getTablePrefix()
            ]);
        } catch (\Exception $e) {
            return $this->error('SQL生成失败：' . $e->getMessage());
        }
    }
}
