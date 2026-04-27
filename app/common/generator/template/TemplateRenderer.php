<?php

namespace app\common\generator\template;

use app\common\generator\interfaces\TemplateRendererInterface;
use app\common\generator\exception\GeneratorException;

/**
 * 模板渲染器
 * 实现模板的加载和渲染功能
 */
class TemplateRenderer implements TemplateRendererInterface
{
    /**
     * 模板目录
     */
    private string $templateDir;

    /**
     * 构造函数
     *
     * @param string $templateDir 模板目录
     */
    public function __construct(string $templateDir = '')
    {
        $this->templateDir = $templateDir;
    }

    /**
     * 渲染模板
     *
     * @param string $template 模板内容
     * @param array $variables 模板变量
     * @return string 渲染后的内容
     */
    public function render(string $template, array $variables): string
    {
        // 替换简单变量 {{varName}}
        $content = $this->replaceVariables($template, $variables);

        // 处理循环模板 {{#each arrayName}} ... {{/each}}
        $content = $this->processLoops($content, $variables);

        // 处理条件模板 {{#if condition}} ... {{/if}}
        $content = $this->processConditions($content, $variables);

        return $content;
    }

    /**
     * 加载模板文件
     *
     * @param string $templatePath 模板文件路径
     * @return string 模板内容
     * @throws GeneratorException
     */
    public function loadTemplate(string $templatePath): string
    {
        $fullPath = $this->getFullTemplatePath($templatePath);

        if (!file_exists($fullPath)) {
            throw GeneratorException::templateNotFound($templatePath);
        }

        return file_get_contents($fullPath);
    }

    /**
     * 获取模板目录
     *
     * @return string
     */
    public function getTemplateDir(): string
    {
        return $this->templateDir;
    }

    /**
     * 设置模板目录
     *
     * @param string $templateDir
     * @return void
     */
    public function setTemplateDir(string $templateDir): void
    {
        $this->templateDir = $templateDir;
    }

    /**
     * 获取完整模板路径
     *
     * @param string $templatePath 模板路径
     * @return string
     */
    private function getFullTemplatePath(string $templatePath): string
    {
        if (str_starts_with($templatePath, '/')) {
            return $templatePath;
        }

        return $this->templateDir . '/' . $templatePath;
    }

    /**
     * 替换简单变量
     *
     * @param string $template 模板内容
     * @param array $variables 变量数组
     * @return string
     */
    private function replaceVariables(string $template, array $variables): string
    {
        foreach ($variables as $key => $value) {
            if (is_string($value) || is_numeric($value)) {
                $template = str_replace('{{' . $key . '}}', $value, $template);
            }
        }

        return $template;
    }

    /**
     * 处理循环模板
     *
     * @param string $template 模板内容
     * @param array $variables 变量数组
     * @return string
     */
    private function processLoops(string $template, array $variables): string
    {
        // 处理 {{#each arrayName}} ... {{/each}} 循环
        $pattern = '/\{\{#each\s+(\w+)\}\}(.*?)\{\{\/each\}\}/s';

        return preg_replace_callback($pattern, function ($matches) use ($variables) {
            $arrayKey = $matches[1];
            $loopTemplate = $matches[2];
            $result = '';

            if (isset($variables[$arrayKey]) && is_array($variables[$arrayKey])) {
                foreach ($variables[$arrayKey] as $index => $item) {
                    $itemTemplate = $loopTemplate;
                    // 替换循环项变量 {{this.property}}
                    if (is_array($item)) {
                        foreach ($item as $prop => $propValue) {
                            $itemTemplate = str_replace('{{this.' . $prop . '}}', $propValue, $itemTemplate);
                        }
                    }
                    $itemTemplate = str_replace('{{@index}}', $index, $itemTemplate);
                    $result .= $itemTemplate;
                }
            }

            return $result;
        }, $template);
    }

    /**
     * 处理条件模板
     *
     * @param string $template 模板内容
     * @param array $variables 变量数组
     * @return string
     */
    private function processConditions(string $template, array $variables): string
    {
        // 处理 {{#if condition}} ... {{/if}} 条件
        $pattern = '/\{\{#if\s+(\w+)\}\}(.*?)\{\{\/if\}\}/s';

        return preg_replace_callback($pattern, function ($matches) use ($variables) {
            $condition = $matches[1];
            $conditionalContent = $matches[2];

            // 检查条件
            $showContent = false;
            if (isset($variables[$condition])) {
                $value = $variables[$condition];
                $showContent = !empty($value) && (!is_array($value) || count($value) > 0);
            } elseif (str_starts_with($condition, 'has')) {
                // 处理 hasRelations 等条件
                $arrayKey = strtolower(substr($condition, 3));
                if (isset($variables[$arrayKey]) && is_array($variables[$arrayKey])) {
                    $showContent = count($variables[$arrayKey]) > 0;
                }
            }

            return $showContent ? $conditionalContent : '';
        }, $template);
    }
}
