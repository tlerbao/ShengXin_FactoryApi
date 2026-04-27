<?php

namespace app\common\generator\interfaces;

/**
 * 代码生成器接口
 * 定义所有代码生成器的标准接口
 */
interface CodeGeneratorInterface
{
    /**
     * 生成代码文件
     *
     * @param array $table 表信息
     * @return array 生成的文件信息
     * @throws \app\common\generator\exception\GeneratorException
     */
    public function generate(array $table): array;

    /**
     * 获取生成器类型
     *
     * @return string
     */
    public function getType(): string;

    /**
     * 获取生成器描述
     *
     * @return string
     */
    public function getDescription(): string;

    /**
     * 验证表信息是否满足生成条件
     *
     * @param array $table 表信息
     * @return bool
     */
    public function validate(array $table): bool;

    /**
     * 获取生成的默认文件路径
     *
     * @param array $table 表信息
     * @return string
     */
    public function getDefaultPath(array $table): string;
}
