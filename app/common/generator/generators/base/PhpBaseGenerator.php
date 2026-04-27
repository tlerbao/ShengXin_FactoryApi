<?php

namespace app\common\generator\generators\base;

use Nette\PhpGenerator\PhpFile;
use Nette\PhpGenerator\ClassType;

/**
 * PHP代码生成器基类
 * 为所有PHP代码生成器提供通用的功能
 */
abstract class PhpBaseGenerator extends BaseGenerator
{
    /**
     * 获取文件语言类型
     *
     * @return string
     */
    protected function getLanguage(): string
    {
        return 'php';
    }

    /**
     * 创建PHP文件对象
     *
     * @param string $namespace 命名空间
     * @param string $className 类名
     * @return PhpFile
     */
    protected function createPhpFile(string $namespace, string $className): PhpFile
    {
        $file = new PhpFile;
        $file->setStrictTypes();

        // 创建命名空间
        $namespaceObj = $file->addNamespace($namespace);

        // 在命名空间中添加类
        $class = $namespaceObj->addClass($className);

        return $file;
    }

    /**
     * 添加use语句
     *
     * @param PhpFile $file PHP文件对象
     * @param array $uses use语句数组
     * @return void
     */
    protected function addUses(PhpFile $file, array $uses): void
    {
        $namespaces = $file->getNamespaces();
        $namespace = reset($namespaces);

        if ($namespace) {
            foreach ($uses as $use) {
                if (is_array($use)) {
                    $namespace->addUse($use[0], $use[1]);
                } else {
                    $namespace->addUse($use);
                }
            }
        }
    }

    /**
     * 添加PHPDoc注释
     *
     * @param ClassType $class 类对象
     * @param string $comment 注释内容
     * @return void
     */
    protected function addClassComment(ClassType $class, string $comment): void
    {
        $class->addComment($comment);
    }

    /**
     * 设置类继承
     *
     * @param ClassType $class 类对象
     * @param string $extends 继承的类名
     * @return void
     */
    protected function setClassExtends(ClassType $class, string $extends): void
    {
        $class->setExtends($extends);
    }

    /**
     * 添加Traits
     *
     * @param ClassType $class 类对象
     * @param array $traits Traits数组
     * @return void
     */
    protected function addTraits(ClassType $class, array $traits): void
    {
        foreach ($traits as $trait) {
            $class->addTrait($trait);
        }
    }

    /**
     * 生成类名
     *
     * @param array $table 表信息
     * @param string $suffix 后缀
     * @return string
     */
    protected function generateClassName(array $table, string $suffix = ''): string
    {
        return $table['class_name'] . $suffix;
    }

    /**
     * 生成命名空间
     *
     * @param string $baseNamespace 基础命名空间
     * @param array $table 表信息
     * @return string
     */
    protected function generateNamespace(string $baseNamespace, array $table): string
    {
        return str_replace('{module}', $table['module_name'], $baseNamespace);
    }

    /**
     * 转换数组为PHP代码字符串
     *
     * @param array $array 数组
     * @param int $indent 缩进级别
     * @return string
     */
    protected function arrayToString(array $array, int $indent = 0): string
    {
        if (empty($array)) {
            return '[]';
        }

        $indentStr = str_repeat('    ', $indent);
        $lines = ['['];

        foreach ($array as $key => $value) {
            $line = $indentStr . '    ';
            if (is_string($key)) {
                $line .= "'{$key}' => ";
            }

            if (is_array($value)) {
                $line .= $this->arrayToString($value, $indent + 1);
            } elseif (is_string($value)) {
                $line .= "'{$value}'";
            } elseif (is_numeric($value)) {
                $line .= $value;
            } elseif (is_bool($value)) {
                $line .= $value ? 'true' : 'false';
            } elseif ($value === null) {
                $line .= 'null';
            } else {
                $line .= "'{$value}'";
            }

            $lines[] = $line . ',';
        }

        $lines[] = $indentStr . ']';
        return implode("\n", $lines);
    }

    /**
     * 格式化PHP代码
     *
     * @param string $code PHP代码
     * @return string
     */
    protected function formatCode(string $code): string
    {
        // 这里可以集成PHP代码格式化工具，如PHP-CS-Fixer
        return $code;
    }
}
