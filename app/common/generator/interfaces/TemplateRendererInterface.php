<?php

namespace app\common\generator\interfaces;

/**
 * 模板渲染接口
 * 定义模板渲染的标准接口
 */
interface TemplateRendererInterface
{
    /**
     * 渲染模板
     *
     * @param string $template 模板内容
     * @param array $variables 模板变量
     * @return string 渲染后的内容
     */
    public function render(string $template, array $variables): string;

    /**
     * 加载模板文件
     *
     * @param string $templatePath 模板文件路径
     * @return string 模板内容
     * @throws \app\common\generator\exception\GeneratorException
     */
    public function loadTemplate(string $templatePath): string;

    /**
     * 获取模板目录
     *
     * @return string
     */
    public function getTemplateDir(): string;

    /**
     * 设置模板目录
     *
     * @param string $templateDir
     * @return void
     */
    public function setTemplateDir(string $templateDir): void;
}
