# 代码生成器架构重构

## 概述

基于**工厂模式 + 策略模式 + 模板方法模式**重新设计的代码生成器架构，将原来集中在一个控制器中的所有逻辑进行了合理的拆分，提高了代码的可维护性、可扩展性和可测试性。

## 架构设计

### 1. 设计模式说明

- **工厂模式**: `CodeGeneratorFactory` 负责创建不同类型的代码生成器
- **策略模式**: 每种类型的代码生成器都是一个独立的策略实现
- **模板方法模式**: `BaseGenerator` 定义了代码生成的通用流程
- **门面模式**: `CodeGeneratorManager` 提供统一的外部接口

### 2. 目录结构

```
app/common/generator/
├── interfaces/                    # 接口层
│   ├── CodeGeneratorInterface.php # 代码生成器接口
│   └── TemplateRendererInterface.php # 模板渲染接口
├── generators/                   # 生成器层
│   ├── base/                    # 基础生成器
│   │   ├── BaseGenerator.php    # 基础生成器抽象类
│   │   └── PhpBaseGenerator.php # PHP代码生成器基类
│   ├── php/                     # PHP代码生成器
│   │   ├── ControllerGenerator.php
│   │   ├── EntityGenerator.php
│   │   └── ModelGenerator.php
│   ├── vue/                     # Vue代码生成器
│   │   ├── VueListGenerator.php
│   │   ├── VueFormGenerator.php
│   │   └── VueDataGenerator.php
│   └── FileGenerator.php        # 文件生成器
├── factory/                     # 工厂层
│   └── CodeGeneratorFactory.php # 生成器工厂
├── manager/                     # 管理器层
│   └── CodeGeneratorManager.php # 生成管理器
├── template/                    # 模板层
│   └── TemplateRenderer.php     # 模板渲染器
├── config/                      # 配置层
│   └── GeneratorConfig.php      # 配置管理
├── exception/                   # 异常层
│   └── GeneratorException.php   # 异常类
└── CodeGeneratorService.php     # 服务门面
```

## 核心组件说明

### 1. 接口层

#### CodeGeneratorInterface

定义了所有代码生成器的标准接口：

```php
interface CodeGeneratorInterface
{
    public function generate(array $table): array;
    public function getType(): string;
    public function getDescription(): string;
    public function validate(array $table): bool;
    public function getDefaultPath(array $table): string;
}
```

#### TemplateRendererInterface

定义了模板渲染的标准接口：

```php
interface TemplateRendererInterface
{
    public function render(string $template, array $variables): string;
    public function loadTemplate(string $templatePath): string;
    // ...
}
```

### 2. 生成器层

#### 基础生成器 (BaseGenerator)

实现了代码生成器的通用功能：

- 模板变量准备
- 文件路径生成
- 表单验证
- 错误处理

#### PHP 生成器基类 (PhpBaseGenerator)

为所有 PHP 代码生成器提供通用功能：

- PHP 文件创建
- 命名空间管理
- use 语句管理
- 类结构生成

#### 具体生成器实现

- **ControllerGenerator**: 生成控制器代码
- **EntityGenerator**: 生成实体类代码
- **ModelGenerator**: 生成模型类代码（包含关联关系）
- **VueListGenerator**: 生成 Vue 列表页面
- **VueFormGenerator**: 生成 Vue 表单页面
- **VueDataGenerator**: 生成 Vue 数据配置文件

### 3. 工厂层

#### CodeGeneratorFactory

负责创建和管理生成器实例：

```php
class CodeGeneratorFactory
{
    public function createGenerator(string $type): CodeGeneratorInterface;
    public function createGenerators(array $types): array;
    public function getSupportedTypes(): array;
    public function validateForGenerators(array $table, array $types = []): array;
}
```

### 4. 管理器层

#### CodeGeneratorManager

提供统一的代码生成接口：

```php
class CodeGeneratorManager
{
    public function preview(array $table, array $types = []): array;
    public function generate(array $table, string $outputDir = '', array $types = [], bool $backup = true): array;
    public function download(array $table, array $types = []): array;
}
```

### 5. 服务层

#### CodeGeneratorService

静态服务门面，提供便捷的访问方式：

```php
class CodeGeneratorService
{
    public static function preview(array $table, array $types = []): array;
    public static function generate(array $table, string $outputDir = '', array $types = [], bool $backup = true): array;
    public static function download(array $table, array $types = []): array;
}
```

## 使用方法

### 1. 控制器中的使用

```php
<?php
namespace app\admin\controller\develop;

use app\admin\controller\AdminController;
use app\common\generator\CodeGeneratorService;
use think\Request;

class CodeGenerator extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        CodeGeneratorService::init([
            'template_dir' => app_path() . 'admin/templates/generator/',
        ]);
    }

    public function preview(Request $request)
    {
        $tableId = $request->param('table_id');
        $types = $request->param('types/a', []); // 指定生成类型

        // 获取表信息
        $tableModel = new \app\common\model\GeneratorTable();
        $table = $tableModel->with(['columns', 'relations'])->find($tableId);

        // 生成预览
        $files = CodeGeneratorService::preview($table->toArray(), $types);

        return $this->success(['files' => $files]);
    }

    public function generate(Request $request)
    {
        $tableId = $request->param('table_id');
        $types = $request->param('types/a', []);
        $outputDir = $request->param('output_dir', '');
        $backup = $request->param('backup', true);

        // 获取表信息
        $tableModel = new \app\common\model\GeneratorTable();
        $table = $tableModel->with(['columns', 'relations'])->find($tableId);

        // 生成代码
        $result = CodeGeneratorService::generate($table->toArray(), $outputDir, $types, $backup);

        return $this->success($result);
    }
}
```

### 2. 直接使用生成器

```php
use app\common\generator\factory\CodeGeneratorFactory;
use app\common\generator\template\TemplateRenderer;
use app\common\generator\config\GeneratorConfig;

// 配置
$config = new GeneratorConfig([
    'template_dir' => '/path/to/templates',
]);
$templateRenderer = new TemplateRenderer('/path/to/templates');

// 创建工厂
$factory = new CodeGeneratorFactory($config, $templateRenderer);

// 创建生成器
$controllerGenerator = $factory->createGenerator('controller');

// 生成代码
$table = [...]; // 表信息
$result = $controllerGenerator->generate($table);
```

### 3. 扩展新的生成器

1. 实现 CodeGeneratorInterface
2. 在 CodeGeneratorFactory 中注册
3. 更新配置

```php
// 1. 创建新的生成器
class CustomGenerator extends BaseGenerator
{
    protected string $type = 'custom';
    protected string $description = '自定义代码生成器';

    public function getDefaultPath(array $table): string
    {
        return "custom/path/{$table['class_name']}.php";
    }

    protected function generateContent(array $table): string
    {
        // 自定义生成逻辑
        return "<?php\n// Custom generated code\n";
    }

    protected function getFileName(array $table): string
    {
        return $table['class_name'] . '.php';
    }

    protected function getLanguage(): string
    {
        return 'php';
    }
}

// 2. 在工厂中注册
public function createGenerator(string $type): CodeGeneratorInterface
{
    switch ($type) {
        case 'custom':
            return new CustomGenerator($this->config, $this->templateRenderer);
        // ... 其他生成器
    }
}
```

## 优势

### 1. 高内聚，低耦合

- 每个生成器只负责一种类型的代码生成
- 职责分离，逻辑清晰

### 2. 易于扩展

- 新增生成器类型只需实现接口
- 不需要修改现有代码

### 3. 易于测试

- 每个组件都可以独立测试
- 依赖注入便于 mock

### 4. 易于维护

- 代码结构清晰
- 遵循设计模式原则

### 5. 配置灵活

- 支持运行时配置
- 支持启用/禁用特定生成器

## 配置说明

### 默认配置

```php
$config = [
    'template_dir' => '',           // 模板目录
    'output_dir' => '',             // 输出目录
    'backup_enabled' => true,       // 是否启用备份
    'file_permissions' => 0755,     // 文件权限
    'generators' => [               // 生成器配置
        'controller' => ['enabled' => true],
        'entity' => ['enabled' => true],
        'model' => ['enabled' => true],
        'vue_list' => ['enabled' => true],
        'vue_form' => ['enabled' => true],
        'vue_data' => ['enabled' => true],
    ],
];
```

### 支持的生成器类型

- `controller`: PHP 控制器
- `entity`: PHP 实体类
- `model`: PHP 模型类
- `vue_list`: Vue 列表页面
- `vue_form`: Vue 表单页面
- `vue_data`: Vue 数据配置

## 异常处理

所有异常都通过 `GeneratorException` 进行统一处理：

```php
try {
    $result = CodeGeneratorService::generate($tableData);
} catch (GeneratorException $e) {
    // 处理生成器异常
    echo $e->getMessage();
}
```

## 最佳实践

1. **依赖注入**: 使用依赖注入而不是直接创建对象
2. **接口编程**: 面向接口编程，便于测试和扩展
3. **单一职责**: 每个类只负责一个职责
4. **配置驱动**: 通过配置控制行为，而不是硬编码
5. **错误处理**: 统一的异常处理机制

## 迁移指南

从旧版本迁移到新架构：

1. 更新控制器使用新的服务接口
2. 删除旧的生成方法
3. 更新前端调用方式（如果需要）
4. 测试所有功能

新架构完全向后兼容，只是将内部实现重构为更好的设计。
