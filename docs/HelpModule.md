# 帮助中心模块开发文档

## 概述

帮助中心模块为管理后台提供帮助文档管理功能，包括帮助分类和帮助文章的增删改查。

## 数据库表结构

### ta_help_category (帮助分类表)

| 字段名        | 类型         | 说明                |
| ------------- | ------------ | ------------------- |
| id            | int(11)      | 主键 ID             |
| category_name | varchar(255) | 分类名称            |
| description   | varchar(255) | 分类说明            |
| status        | tinyint(4)   | 状态：1 启用 2 禁用 |
| sort          | int(11)      | 排序                |
| created_at    | int(11)      | 创建时间            |
| updated_at    | int(11)      | 更新时间            |
| deleted_at    | int(11)      | 软删除字段          |
| creator_id    | int(11)      | 创建人 ID           |

### ta_help (帮助文章表)

| 字段名      | 类型         | 说明       |
| ----------- | ------------ | ---------- |
| id          | int(11)      | 主键 ID    |
| title       | varchar(255) | 标题       |
| category_id | int(11)      | 所属分类   |
| abstract    | varchar(255) | 摘要       |
| content     | text         | 内容       |
| created_at  | int(11)      | 创建时间   |
| updated_at  | int(11)      | 更新时间   |
| deleted_at  | int(11)      | 软删除字段 |
| creator_id  | int(11)      | 创建人 ID  |

## 文件结构

```
app/
├── common/
│   └── model/
│       ├── HelpCategory.php    # 帮助分类模型
│       └── Help.php             # 帮助文章模型
└── admin/
    ├── entity/
    │   └── content/
    │       ├── HelpCategory.php # 帮助分类实体
    │       └── Help.php         # 帮助文章实体
    ├── controller/
    │   └── content/
    │       ├── HelpCategory.php # 帮助分类控制器
    │       └── Help.php         # 帮助文章控制器
    └── route.php               # 路由配置
```

## API 接口

### 帮助分类 (HelpCategory)

基础路由前缀：`/content/help-category`

| 方法   | 路径                             | 说明                 |
| ------ | -------------------------------- | -------------------- |
| GET    | `/content/help-category`         | 获取分类列表（分页） |
| GET    | `/content/help-category/:id`     | 获取分类详情         |
| POST   | `/content/help-category`         | 创建分类             |
| PUT    | `/content/help-category/:id`     | 更新分类             |
| DELETE | `/content/help-category/:id`     | 删除分类             |
| POST   | `/content/help-category/deletes` | 批量删除分类         |
| POST   | `/content/help-category/sort`    | 批量排序             |

### 帮助文章 (Help)

基础路由前缀：`/content/help`

| 方法   | 路径                    | 说明                 |
| ------ | ----------------------- | -------------------- |
| GET    | `/content/help`         | 获取文章列表（分页） |
| GET    | `/content/help/:id`     | 获取文章详情         |
| POST   | `/content/help`         | 创建文章             |
| PUT    | `/content/help/:id`     | 更新文章             |
| DELETE | `/content/help/:id`     | 删除文章             |
| POST   | `/content/help/deletes` | 批量删除文章         |

## Model 层说明

### HelpCategory 模型

- **命名空间**: `app\common\model\HelpCategory`
- **表名**: `help_category`
- **搜索字段**:
  - `category_name`: 模糊搜索
  - `status`: 精确搜索
- **关联关系**:
  - `helps()`: 一对多关联帮助文章

### Help 模型

- **命名空间**: `app\common\model\Help`
- **表名**: `help`
- **搜索字段**:
  - `title`: 模糊搜索
  - `category_id`: 精确搜索
  - `status`: 精确搜索
- **关联关系**:
  - `category()`: 多对一关联帮助分类

## Entity 层说明

### HelpCategory 实体

- **命名空间**: `app\admin\entity\content\HelpCategory`
- **配置**:
  - `isPaginate`: true（启用分页）
  - `withRelations`: ['helps']（预加载关联的帮助文章）

### Help 实体

- **命名空间**: `app\admin\entity\content\Help`
- **配置**:
  - `isPaginate`: true（启用分页）
  - `withRelations`: ['category']（预加载关联的分类）

## Controller 层说明

### HelpCategory 控制器

- **命名空间**: `app\admin\controller\content\HelpCategory`
- **继承**: `AdminController`
- **功能**: 继承基础 CRUD 功能，包括增删改查、批量删除、排序等

### Help 控制器

- **命名空间**: `app\admin\controller\content\Help`
- **继承**: `AdminController`
- **功能**: 继承基础 CRUD 功能，包括增删改查、批量删除等

## 权限配置

所有接口均受以下中间件保护：

1. **AdminAuthMiddleware**: 后台登录认证
2. **OperateLogMiddleware**: 操作日志记录
3. **PermissionGateMiddleware**: 权限验证

需要在权限管理中为对应角色分配以下权限：

- `content.help-category.*`: 帮助分类管理权限
- `content.help.*`: 帮助文章管理权限

## 使用示例

### 获取帮助分类列表

```bash
GET /content/help-category?page=1&limit=10
```

响应示例：

```json
{
  "code": 200,
  "message": "success",
  "data": {
    "list": [
      {
        "id": 1,
        "category_name": "常见问题",
        "description": "用户常见问题解答",
        "status": 1,
        "sort": 1000,
        "helps": []
      }
    ],
    "total": 1
  }
}
```

### 创建帮助文章

```bash
POST /content/help
Content-Type: application/json

{
  "title": "如何注册账号",
  "category_id": 1,
  "abstract": "详细介绍账号注册流程",
  "content": "<p>注册步骤：...</p>"
}
```

## 注意事项

1. 所有接口需要携带有效的 Token
2. 删除分类前需确保该分类下没有关联的帮助文章
3. 创建和更新文章时，`category_id` 必须存在
4. `content` 字段支持富文本 HTML 内容
5. 软删除机制：删除的数据不会物理删除，仅设置 `deleted_at` 字段

## 开发者

- 创建日期：2025 年 10 月 15 日
- 模块位置：`app/admin/controller/content`

