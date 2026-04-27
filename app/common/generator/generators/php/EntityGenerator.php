<?php

namespace app\common\generator\generators\php;

use app\common\generator\generators\base\PhpBaseGenerator;

/**
 * Entity代码生成器
 */
class EntityGenerator extends PhpBaseGenerator
{
    /**
     * 生成器类型
     */
    protected string $type = 'entity';

    /**
     * 生成器描述
     */
    protected string $description = '生成实体类代码';

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string
    {
        return "app/admin/entity/{$table['module_name']}/" . $this->getFileName($table);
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
        $config = $this->config->getGeneratorConfig('entity');

        $namespace = $this->generateNamespace($config['namespace'], $table);
        $className = $this->generateClassName($table);

        $file = $this->createPhpFile($namespace, $className);

        // 添加use语句
        $uses = [
            'app\\common\\support\\AndyEntity',
        ];
        $this->addUses($file, $uses);

        // 获取类对象
        $namespaces = $file->getNamespaces();
        $namespaceObj = reset($namespaces);
        $class = $namespaceObj->getClasses()[$className];

        // 设置类继承
        $this->setClassExtends($class, $config['extends']);

        // 添加PHPDoc注释
        $this->addClassComment($class, "代码生成器自动生成的Entity - {$table['table_comment']}");

        // 添加getOptions方法
        $this->addGetOptionsMethod($class);

        return (string) $file;
    }

    /**
     * 添加getOptions方法
     *
     * @param \Nette\PhpGenerator\ClassType $class 类对象
     * @return void
     */
    private function addGetOptionsMethod($class): void
    {
        $method = $class->addMethod('getOptions');
        $method->setVisibility('protected');
        $method->setReturnType('array');

        $options = [
            '...parent::getOptions()',
        ];

        $method->setBody("return [\n    " . implode(",\n    ", $options) . "\n];");

        $method->addComment("获取配置选项");
    }
}
