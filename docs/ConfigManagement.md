# 配置管理 + 系统设置模块

本文档介绍配置管理和系统设置模块的实现方案，支持动态配置项、前端联动显示、实例化配置管理。

## 功能特性

### 1. 配置管理模块（后台功能）

- ✅ 支持新增、删除、编辑配置项
- ✅ 配置项信息包括：分组、标题、标识（key）、值（value）、输入组件类型、排序、说明、是否系统内置
- ✅ 支持**实例化配置**（`instance`），同一服务商可有多个不同实例（例如 `qiniu_main`、`tencent_cos_backup`）
- ✅ 支持**父子配置联动**：
  - 父配置（如 `default_upload_driver`）选择不同值时，显示不同的子配置组
  - 子配置通过 `parent_key` + `parent_value` + `parent_condition` 绑定到某个父配置值

### 2. 系统设置模块（前端功能）

- ✅ 动态渲染配置项，自动根据配置组件类型生成 UI（文本框、单选、下拉、上传等）
- ✅ 当父配置值改变时，自动刷新显示对应子配置组（前端联动）
- ✅ 提交时一次性提交所有已编辑配置的值

### 3. 快速读取配置（前后端通用）

- ✅ 后端提供统一方法 `ConfigEntity::getInstanceConfig($instance)` 直接获取某个实例全部配置
- ✅ 提供 `ConfigEntity::get($key, $default=null)` 获取单个配置
- ✅ 所有配置缓存到 Redis 或本地缓存，支持刷新

## 数据表结构

### `ta_config` 表

```sql
CREATE TABLE `ta_config` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `group` VARCHAR(50) NOT NULL COMMENT '配置分组，如 upload、site',
    `title` VARCHAR(100) NOT NULL COMMENT '配置标题',
    `key` VARCHAR(100) NOT NULL COMMENT '配置标识（唯一）',
    `value` TEXT COMMENT '配置值（JSON 或字符串）',
    `component` VARCHAR(50) NOT NULL COMMENT '前端组件类型，如 input、select、upload',
    `options` TEXT COMMENT '可选项（JSON），用于 select/radio',
    `instance` VARCHAR(100) COMMENT '实例标识，如 qiniu_main、tencent_cos_backup',
    `parent_key` VARCHAR(100) COMMENT '父配置标识',
    `parent_value` VARCHAR(100) COMMENT '当父配置值等于该值时显示',
    `parent_condition` VARCHAR(100) COMMENT '父配置匹配条件（=、!=、in、not_in、>、<、>=、<=）',
    `is_system` TINYINT(1) DEFAULT 0 COMMENT '是否系统内置（不能删除）',
    `sort` INT DEFAULT 0 COMMENT '排序',
    `remark` VARCHAR(255) COMMENT '备注',
    `created_at` DATETIME,
    `updated_at` DATETIME,

    UNIQUE KEY `key` (`key`),
    KEY `group` (`group`),
    KEY `instance` (`instance`),
    KEY `parent_key` (`parent_key`)
);
```

## 后端实现

### 文件结构

```
app/
├── common/
│   ├── model/Config.php                    # 配置模型
│   └── service/ConfigService.php           # 配置服务
└── admin/
    ├── entity/system/Config.php            # 配置实体
    └── controller/system/Config.php        # 配置控制器
```

### 核心类说明

#### 1. ConfigService 统一服务

```php
class ConfigService {
    public static function get($key, $default=null);              // 获取单个配置
    public static function getInstanceConfig($instance): array;   // 获取实例配置
    public static function refreshCache(): void;                  // 刷新缓存
    public static function getGroup($group): array;               // 获取配置组
    public static function saveConfigs(array $configs): bool;     // 批量保存
}
```

#### 2. ConfigEntity 实体层

```php
class Config extends AndyEntity {
    // 缓存管理
    public static function refreshCache(): void;

    // 配置读取
    public static function get($key, $default = null);
    public static function getInstanceConfig($instance): array;

    // 配置管理
    public function getGroupConfigs($group): array;
    public function saveConfigs(array $configs): bool;
    public function getGroups(): array;

        // 注意：所有联动逻辑和表现层逻辑均已移至前端 utils.ts 统一处理
}
```

### API 接口

#### 配置管理接口

- `GET /config/groups` - 获取配置分组列表
- `GET /config/group?group={group}` - 获取分组配置项
- `GET /config/settings?group={group}` - 获取分组配置（用于系统设置）
- `POST /config/save-settings` - 保存系统设置
- `GET /config/instance?instance={instance}` - 获取实例配置
- `GET /config/value?key={key}` - 获取单个配置值
- `POST /config/refresh-cache` - 刷新配置缓存
- （已移除）带联动的配置接口，联动逻辑统一由前端处理
- （已移除）导入/导出接口，统一通过标准 CRUD 与缓存刷新完成配置管理
- `Resource /config` - 标准 CRUD 接口

## 前端实现

### 文件结构

```
src/views/system/
├── config/
│   ├── data.ts                 # 配置管理数据定义
│   ├── list.vue               # 配置管理列表页面
│   └── modules/form.vue       # 配置表单组件
└── settings/
    └── index.vue              # 系统设置页面（动态表单）
```

### 核心功能

#### 1. 配置管理页面 (`config/list.vue`)

- 配置项的增删改查
- （已移除）批量导入/导出配置
- 缓存刷新功能
- 按分组筛选

#### 2. 系统设置页面 (`settings/index.vue`)

- 动态表单渲染，支持多种组件类型：

  - 文本输入框 (`input`)
  - 文本域 (`textarea`)
  - 数字输入框 (`number`)
  - 下拉选择 (`select`)
  - 单选框 (`radio`)
  - 复选框 (`checkbox`)
  - 开关 (`switch`)
  - 文件上传 (`upload`)
  - 日期选择 (`date`)
  - 日期时间选择 (`datetime`)
  - 时间选择 (`time`)
  - 颜色选择 (`color`)
  - 评分 (`rate`)
  - 滑块 (`slider`)

- 父子配置联动显示
- 分组切换
- 批量保存

### 联动逻辑实现

前端通过 `visibleConfigs` 计算属性实现联动：

```javascript
const visibleConfigs = computed(() => {
  return formConfigs.value.filter((config) => {
    if (!config.parent_key) return true;
    const parentValue = formData.value[config.parent_key];
    return checkCondition(
      parentValue,
      config.parent_value,
      config.parent_condition
    );
  });
});
```

支持的条件类型：

- `=` / `==` - 等于
- `!=` - 不等于
- `>` - 大于
- `<` - 小于
- `>=` - 大于等于
- `<=` - 小于等于
- `in` - 包含（逗号分隔的值列表）
- `not_in` - 不包含

## 示例配置数据

系统预设了以下配置分组和示例数据：

### 站点配置 (`site`)

- 网站名称
- 网站标题
- 网站描述
- 网站关键词
- 网站 LOGO

### 上传配置 (`upload`)

- 默认上传驱动（父配置）
- 最大上传大小
- **本地存储**（当驱动=local 时显示）
  - 存储路径
  - 访问域名
- **腾讯云 COS**（当驱动=tencent_cos 时显示）
  - SecretId
  - SecretKey
  - 存储桶
  - 地域
  - 访问域名
- **七牛云**（当驱动=qiniu 时显示）
  - AccessKey
  - SecretKey
  - 存储空间
  - 访问域名

### 系统配置 (`system`)

- 系统维护状态
- 缓存驱动

## 使用示例

### 后端使用配置

```php
// 获取单个配置
$siteName = ConfigService::get('site_name', 'AndyAdmin');

// 获取实例配置
$cosConfig = ConfigService::getInstanceConfig('tencent_cos');

// 获取上传配置
$uploadConfig = ConfigService::getUploadConfig(); // 自动根据默认驱动获取

// 获取站点配置组
$siteConfigs = ConfigService::getGroup('site');
```

### 前端 API 调用

```javascript
// 获取系统设置
const { data } = await getConfigSettingsApi("upload");

// 保存配置
await saveConfigSettingsApi({
  site_name: "My Site",
  default_upload_driver: "qiniu",
});

// 获取实例配置
const qiniuConfig = await getConfigInstanceApi("qiniu");
```

## 部署说明

### 1. 运行数据库迁移

```bash
php think migrate:run
```

### 2. 导入种子数据

```bash
php think seed:run
```

### 3. 安装前端依赖

```bash
cd apps/web-ele
pnpm install
```

### 4. 添加菜单权限

在权限管理中添加以下菜单项：

- 系统管理
  - 配置管理 (`/system/config`)
  - 系统设置 (`/system/settings`)

## 扩展说明

### 添加新的配置分组

1. 在 `ConfigSeed.php` 中添加新的配置项
2. 在前端 `configGroups` 中添加新分组
3. 根据需要实现特定的业务逻辑

### 添加新的组件类型

1. 在前端 `utils.ts` 的 `getFormCreateType` 方法中添加映射
2. 在前端 `utils.ts` 的 `getComponentProps` 方法中添加组件属性配置

### 实现复杂联动

可以通过 `parent_condition` 字段实现更复杂的联动条件，支持多种比较操作符和逻辑判断。

## 注意事项

1. **配置键唯一性**：所有配置的 `key` 必须全局唯一
2. **实例命名规范**：建议使用 `{服务商}_{用途}` 格式命名
3. **敏感配置加密**：对于 API Key、Secret 等敏感配置需要加密存储
4. **缓存策略**：配置修改后会自动刷新缓存，生产环境建议使用 Redis 缓存
5. **权限控制**：系统内置配置不能删除，需要适当的权限控制
