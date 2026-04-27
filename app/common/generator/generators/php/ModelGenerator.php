<?php

namespace app\common\generator\generators\php;

use app\common\generator\generators\base\PhpBaseGenerator;
use app\common\model\GeneratorRelation;

/**
 * Model代码生成器
 */
class ModelGenerator extends PhpBaseGenerator
{
    /**
     * 生成器类型
     */
    protected string $type = 'model';

    /**
     * 生成器描述
     */
    protected string $description = '生成模型类代码';

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string
    {
        return "app/common/model/" . $this->getFileName($table);
    }

    /**
     * 获取文件名
     *
     * @param array $table 表信息
     * @return string
     */
    protected function getFileName(array $table): string
    {
        return $this->generateClassName($table) . '.php';
    }

    /**
     * 生成文件内容
     *
     * @param array $table 表信息
     * @return string
     */
    protected function generateContent(array $table): string
    {
        $config = $this->config->getGeneratorConfig('model');

        $namespace = $config['namespace'];
        $className = $this->generateClassName($table);

        $file = $this->createPhpFile($namespace, $className);

        // 添加use语句
        $uses = [
            'app\\common\\support\\AndyModel',
        ];
        $this->addUses($file, $uses);

        // 获取类对象
        $namespaces = $file->getNamespaces();
        $namespaceObj = reset($namespaces);
        $class = $namespaceObj->getClasses()[$className];

        // 设置类继承
        $this->setClassExtends($class, $config['extends']);

        // 添加PHPDoc注释
        $this->addClassComment($class, "代码生成器自动生成的Model - {$table['table_comment']}");

        // 添加getOptions方法
        $this->addGetOptionsMethod($class, $table);

        // 添加关联关系方法
        $this->addRelationshipMethods($class, $table);

        return (string) $file;
    }

    /**
     * 添加getOptions方法
     *
     * @param \Nette\PhpGenerator\ClassType $class 类对象
     * @param array $table 表信息
     * @return void
     */
    private function addGetOptionsMethod($class, array $table): void
    {
        $method = $class->addMethod('getOptions');
        $method->setVisibility('protected');
        $method->setReturnType('array');

        // 构建searchable配置
        $searchable = $this->buildSearchableConfig($table);

        // 构建autoWriteRelations配置
        $autoWriteRelations = $this->buildAutoWriteRelationsConfig($table);

        $options = [
            '...parent::getOptions()',
            "'name' => '{$table['table_name']}'",
            "'isPaginate' => " . ($table['is_paginate'] ? 'true' : 'false'),
            "'isSoftDelete' => " . ($table['delete_type'] == 1 ? 'true' : 'false'),
        ];

        if (!empty($searchable)) {
            $options[] = "'searchable' => [\n        " . implode(",\n        ", $searchable) . "\n    ]";
        }

        if (!empty($autoWriteRelations)) {
            $options[] = "'autoWriteRelations' => [\n        " . implode(",\n        ", $autoWriteRelations) . "\n    ]";
        }

        $method->setBody("return [\n    " . implode(",\n    ", $options) . "\n];");

        $method->addComment("获取配置选项");
    }

    /**
     * 构建searchable配置
     *
     * @param array $table 表信息
     * @return array
     */
    private function buildSearchableConfig(array $table): array
    {
        $searchable = [];
        $columns = is_object($table['columns']) ? $table['columns']->toArray() : $table['columns'];

        foreach ($columns as $column) {
            if (!empty($column['is_search']) && !empty($column['search_type'])) {
                $searchable[] = "'{$column['column_name']}' => '{$column['search_type']}'";
            }
        }

        return $searchable;
    }

    /**
     * 构建autoWriteRelations配置
     *
     * @param array $table 表信息
     * @return array
     */
    private function buildAutoWriteRelationsConfig(array $table): array
    {
        $autoWriteRelations = [];
        $relationModel = new GeneratorRelation();
        $relations = $relationModel->where('table_id', $table['id'])->select()->toArray();

        foreach ($relations as $relation) {
            if (!empty($relation['auto_write']) && !empty($relation['relation_name'])) {
                $autoWriteRelations[] = "'{$relation['relation_name']}'";
            }
        }

        return $autoWriteRelations;
    }

    /**
     * 添加关联关系方法
     *
     * @param \Nette\PhpGenerator\ClassType $class 类对象
     * @param array $table 表信息
     * @return void
     */
    private function addRelationshipMethods($class, array $table): void
    {
        $relationModel = new GeneratorRelation();
        $relations = $relationModel->where('table_id', $table['id'])->select()->toArray();

        foreach ($relations as $relation) {
            $this->addRelationshipMethod($class, $relation);
        }
    }

    /**
     * 添加单个关联关系方法
     *
     * @param \Nette\PhpGenerator\ClassType $class 类对象
     * @param array $relation 关联关系信息
     * @return void
     */
    private function addRelationshipMethod($class, array $relation): void
    {
        $methodName = $relation['relation_name'];
        $relationType = $relation['relation_type'];

        $method = $class->addMethod($methodName);
        $method->setVisibility('public');
        $method->addComment("{$relationType} 关联关系 - {$relation['foreign_table']}");

        $body = $this->generateRelationMethodBody($relation);
        $method->setBody($body);
    }

    /**
     * 生成关联关系方法体
     *
     * @param array $relation 关联关系信息
     * @return string
     */
    private function generateRelationMethodBody(array $relation): string
    {
        $relationType = $relation['relation_type'];
        $modelClass = "app\\common\\model\\{$relation['relation_model']}";

        switch ($relationType) {
            case 'hasOne':
                return "return \$this->hasOne({$modelClass}::class, '{$relation['foreign_key']}', '{$relation['local_key']}');";

            case 'hasMany':
                return "return \$this->hasMany({$modelClass}::class, '{$relation['foreign_key']}', '{$relation['local_key']}');";

            case 'belongsTo':
                return "return \$this->belongsTo({$modelClass}::class, '{$relation['foreign_key']}', '{$relation['local_key']}');";

            case 'belongsToMany':
                $pivotTable = $relation['pivot_table'] ?: '';
                return "return \$this->belongsToMany({$modelClass}::class, '{$pivotTable}', '{$relation['foreign_key']}', '{$relation['local_key']}');";

            default:
                return "// TODO: 实现 {$relationType} 关联关系";
        }
    }
}
