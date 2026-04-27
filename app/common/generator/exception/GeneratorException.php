<?php

namespace app\common\generator\exception;

use Exception;

/**
 * 代码生成器异常类
 */
class GeneratorException extends Exception
{
    /**
     * 构造函数
     *
     * @param string $message 错误信息
     * @param int $code 错误码
     * @param \Throwable|null $previous 前一个异常
     */
    public function __construct(string $message = "", int $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /**
     * 创建模板未找到异常
     *
     * @param string $templateName 模板名称
     * @return static
     */
    public static function templateNotFound(string $templateName): self
    {
        return new static("模板文件未找到: {$templateName}");
    }

    /**
     * 创建生成器类型不支持异常
     *
     * @param string $type 生成器类型
     * @return static
     */
    public static function unsupportedGeneratorType(string $type): self
    {
        return new static("不支持的生成器类型: {$type}");
    }

    /**
     * 创建文件写入失败异常
     *
     * @param string $filePath 文件路径
     * @return static
     */
    public static function fileWriteFailed(string $filePath): self
    {
        return new static("文件写入失败: {$filePath}");
    }

    /**
     * 创建表信息验证失败异常
     *
     * @param string $reason 失败原因
     * @return static
     */
    public static function validationFailed(string $reason): self
    {
        return new static("表信息验证失败: {$reason}");
    }
}
