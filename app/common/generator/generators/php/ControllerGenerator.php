<?php

namespace app\common\generator\generators\php;

use app\common\generator\generators\base\PhpBaseGenerator;
use Nette\PhpGenerator\ClassType;

/**
 * Controller代码生成器
 */
class ControllerGenerator extends PhpBaseGenerator
{
    /**
     * 生成器类型
     */
    protected string $type = 'controller';

    /**
     * 生成器描述
     */
    protected string $description = '生成控制器代码';

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string
    {
        return "app/admin/controller/{$table['module_name']}/" . $this->getFileName($table);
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
        $config = $this->config->getGeneratorConfig('controller');

        $namespace = $this->generateNamespace($config['namespace'], $table);
        $className = $this->generateClassName($table);
        $entityClass = "app\\admin\\entity\\" . $table['module_name'] . "\\" . $table['entity_name'];

        $file = $this->createPhpFile($namespace, $className);

        // 添加use语句
        $uses = [
            'app\\admin\\controller\\AdminController',
            [$entityClass, $table['entity_name'] . 'Entity'],
        ];
        $this->addUses($file, $uses);

        // 获取类对象
        $namespaces = $file->getNamespaces();
        $namespaceObj = reset($namespaces);
        $class = $namespaceObj->getClasses()[$className];

        // 设置类继承
        $this->setClassExtends($class, $config['extends']);

        // 添加PHPDoc注释
        $this->addClassComment($class, "控制器类 - {$table['table_comment']}");

        // 添加Traits
        if (!empty($config['traits'])) {
            foreach ($config['traits'] as $trait) {
                $class->addTrait($trait);
            }
        }

        // 添加entity属性注释
        $class->addComment("@property {$table['entity_name']}Entity \$entity");

        // 添加initialize方法
        $this->addInitializeMethod($class, $table['entity_name']);

        return (string) $file;
    }

    /**
     * 添加initialize方法
     *
     * @param ClassType $class 类对象
     * @param string $entityName 实体类名
     * @return void
     */
    private function addInitializeMethod(ClassType $class, string $entityName): void
    {
        $method = $class->addMethod('initialize');
        $method->setVisibility('public');
        $method->setReturnType('void');
        $method->setBody("parent::initialize();\n\$this->entity = new {$entityName}Entity();");

        $method->addComment("初始化方法");
    }
}
