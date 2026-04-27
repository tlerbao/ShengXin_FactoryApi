<?php

namespace app\admin\service;

use app\common\model\DictType;
use app\common\model\DictData;
use app\common\support\AndyModel;

/**
 * 枚举生成服务类
 * 根据字典管理系统自动生成PHP8.1枚举类
 */
class EnumGeneratorService
{
    /**
     * 枚举类模板
     */
    private const ENUM_TEMPLATE = <<<'PHP'
<?php

namespace app\common\enums;

/**
 * {description}
 * 自动生成于 {generated_at}
 */
enum {enum_name}: string
{
{enum_cases}

    /**
     * 获取枚举名称
     * @return string
     */
    public function name(): string
    {
        return match($this) {
{label_matches}
        };
    }

    /**
     * 获取枚举值
     * @return string
     */
    public function value(): string
    {
        return match($this) {
{value_matches}
        };
    }

    /**
     * 断言枚举值是否有效
     * @param string $value
     * @return bool
     */
    public function assert(string $value): bool
    {
        return $this->value === $value;
    }
}
PHP;

    /**
     * 生成单个字典类型的枚举类
     */
    public function generateEnum(string $dictCode): bool
    {
        try {
            // 获取字典类型信息
            $dictType = DictType::where('code', $dictCode)
                ->where('status', 1)
                ->find();

            if (!$dictType) {
                throw new \Exception("字典类型 {$dictCode} 不存在或已禁用");
            }

            // 获取字典数据
            $dictData = DictData::where('type_id', $dictType->id)
                ->where('status', 1)
                ->order('sort', 'asc')
                ->select();

            if ($dictData->isEmpty()) {
                throw new \Exception("字典类型 {$dictCode} 没有可用的数据");
            }

            // 生成枚举类内容
            $enumContent = $this->buildEnumContent($dictType, $dictData);

            // 生成枚举类文件名
            $enumFileName = $this->getEnumFileName($dictType->code);
            $enumFilePath = $this->getEnumFilePath($enumFileName);

            // 写入文件
            if (file_put_contents($enumFilePath, $enumContent) === false) {
                throw new \Exception("无法写入枚举文件: {$enumFilePath}");
            }

            return true;
        } catch (\Exception $e) {
            // 记录错误日志
            \think\facade\Log::error("生成枚举失败: " . $e->getMessage(), [
                'dict_code' => $dictCode,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * 批量生成所有字典类型的枚举类
     */
    public function generateAllEnums(): array
    {
        $results = [];

        try {
            // 获取所有启用的字典类型
            $dictTypes = DictType::where('status', 1)->select();

            foreach ($dictTypes as $dictType) {
                try {
                    $success = $this->generateEnum($dictType->code);
                    $results[$dictType->code] = [
                        'success' => $success,
                        'message' => '生成成功'
                    ];
                } catch (\Exception $e) {
                    $results[$dictType->code] = [
                        'success' => false,
                        'message' => $e->getMessage()
                    ];
                }
            }

            return $results;
        } catch (\Exception $e) {
            \think\facade\Log::error("批量生成枚举失败: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * 构建枚举类内容
     */
    private function buildEnumContent($dictType, $dictData): string
    {
        $enumName = $this->getEnumClassName($dictType->code);
        $description = $dictType->remark ?: $dictType->name;

        // 生成枚举案例
        $enumCases = [];
        $labelMatches = [];
        $valueMatches = [];

        foreach ($dictData as $index => $data) {
            // 使用 key 字段作为 caseName，如果没有则使用简单的 item 命名
            $caseName = $this->sanitizeCaseName($data->key, $index);
            $caseValue = $data->value;
            $caseLabel = $data->label;

            // 为每个 case 添加注释
            $enumCases[] = "    /**\n     * {$caseLabel}\n     */\n    case {$caseName} = '{$caseValue}';";
            $labelMatches[] = "            self::{$caseName} => '{$caseLabel}',";
            $valueMatches[] = "            self::{$caseName} => '{$caseValue}',";
        }

        // 替换模板变量
        $content = str_replace(
            [
                '{description}',
                '{generated_at}',
                '{enum_name}',
                '{enum_cases}',
                '{label_matches}',
                '{value_matches}'
            ],
            [
                $description,
                date('Y-m-d H:i:s'),
                $enumName,
                implode("\n", $enumCases),
                implode("\n", $labelMatches),
                implode("\n", $valueMatches)
            ],
            self::ENUM_TEMPLATE
        );

        return $content;
    }

    /**
     * 获取枚举类名
     */
    private function getEnumClassName(string $dictCode): string
    {
        // 将下划线命名转换为大驼峰命名
        $parts = explode('_', $dictCode);
        $className = '';

        foreach ($parts as $part) {
            $className .= ucfirst(strtolower($part));
        }

        // 直接添加 Enum 前缀，避免与 PHP 关键字冲突
        return $className . 'Enum';
    }

    /**
     * 获取枚举文件名
     */
    private function getEnumFileName(string $dictCode): string
    {
        return $this->getEnumClassName($dictCode) . '.php';
    }

    /**
     * 获取枚举文件路径
     */
    private function getEnumFilePath(string $fileName): string
    {
        $enumDir = app()->getRootPath() . 'app/common/enums/';

        // 确保目录存在
        if (!is_dir($enumDir)) {
            mkdir($enumDir, 0755, true);
        }

        return $enumDir . $fileName;
    }

    /**
     * 清理枚举常量名称，确保符合 PHP 标识符规范
     * - 仅保留字母、数字、下划线
     * - 首字符为字母或下划线
     * - 全部转为大写
     * - 若为空或首字符不合法，则自动补全
     */
    private function sanitizeCaseName(string $key, int $index): string
    {
        // 若 key 为空，返回默认项
        if (empty($key)) {
            return 'ITEM_' . ($index + 1);
        }

        // 替换为下划线分隔（兼容中划线、空格等）
        $name = preg_replace('/[\s\-]+/', '_', $key);

        // 移除非字母、数字、下划线
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $name);

        // 若首字符不是字母或下划线，前置下划线
        if (!preg_match('/^[a-zA-Z_]/', $name)) {
            $name = 'CASE_' . $name;
        }

        // 转为大写
        $name = strtoupper($name);

        // 若处理后为空，兜底
        if ($name === '' || $name === '_') {
            return 'ITEM_' . ($index + 1);
        }

        return $name;
    }
}
