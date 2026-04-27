# AGENTS.md

## 项目事实
- ThinkPHP 8 + ThinkORM 4 的 PHP API 后端；HTTP 入口是 `public/index.php`。
- `composer.json` 要求 PHP `>=8.0`，PSR-4 只映射 `app\` 到 `app/`，`extend/` 走 PSR-0。
- `app/service.php` 注册 `AppService` 与 `FilesystemService`；`AppService` 会自动加载 `app/*/route.php` 与 `app/*/event.php`，并把所有数据库连接的 `query` 替换为 `AndyQuery`。
- 当前主要业务入口是 `app/admin/route.php`；`app/api/` 为空，`route/app.php` 基本为空。
- `config/route.php` 开启 `url_route_must=true`，不要依赖未声明的控制器自动路由。

## 可验证命令
- 安装依赖：`composer install`；dump autoload 后会自动执行 `php think service:discover` 和 `php think vendor:publish`。
- 唯一可见 CI 测试命令来自 `.travis.yml`：`php think unit`；仓库未发现 `phpunit.xml*`、`tests/`、PHPStan/Pint/PHP-CS-Fixer 配置。
- 控制台命令在 `config/console.php`：`app:test`、`schedule:run`、`schedule:list`、`schedule:execute`、`schedule:stats`；`sms:test` 被注册但未找到对应 `app/console/command/SmsTest.php`。

## 分层与生成约定
- Controller 放各应用 `controller/`，admin 控制器继承 `app\admin\controller\AdminController`。
- `AdminController` 已组合 `Response`、`Resource`、`Auth`；基础 `index/save/read/update/delete/deletes/enable` 由 `Resource` trait 实现，普通资源控制器不要重复写这些方法。
- 资源控制器通常只在 `initialize()` 中 `parent::initialize(); $this->entity = new XxxEntity();`，可参考 `app/admin/controller/permission/Brand.php`。
- Model 统一在 `app/common/model`，继承 `AndyModel`，类名大驼峰且无 `Model` 后缀；通过 `getOptions()` 配置 `name`、`searchable` 等，不写表前缀。
- Entity 放对应应用的 `entity/` 子目录，继承 `AndyEntity`，类名与 Model 同名且无后缀；`AndyEntity` 会按类名自动映射 `app\common\model\<ClassName>`，Entity 内通常不要手动引入 Model。
- 控制器调用 Entity 层；除原生 SQL 等特殊场景外，避免直接用 `Db` 查询。
- 新增资源路由时在模块 `route.php` 显式声明，常见模式是先声明批量/自定义路由（如 `post <name>/deletes`），再 `Route::resource(...)`。

## 数据库与代码生成
- 项目数据库名：`shengxin_factory`；查看/管理数据库优先用 DBHub/MCP，并先选择该库。
- 除非任务明确要求结构变更，不要主动新增 migration；已有迁移位于 `database/migrations/`。
- 生成 CRUD/资源代码前先看 `.cursor/commands/phpcurd.md`；代码生成器自身说明在 `app/common/generator/README.md`。
- 现有高优先级规则来源：`CLAUDE.md` 与 `.cursor/rules/api-project-rule.mdc`，若与猜测冲突，以代码和这些规则为准。
