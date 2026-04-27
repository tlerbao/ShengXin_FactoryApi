# 配置系统组件属性管理方案

## 概述

本方案将组件属性处理逻辑从后端迁移到前端，实现了更灵活的组件属性管理。后端只负责存储自定义配置，前端负责合并默认属性和自定义属性。

## 数据库结构变更

### 新增字段

```sql
-- 新增的字段
ALTER TABLE config ADD COLUMN placeholder VARCHAR(255) COMMENT '组件占位符文本' AFTER options;
ALTER TABLE config ADD COLUMN props TEXT COMMENT '组件属性配置（JSON）' AFTER placeholder;
```

### 字段用途

- `placeholder`: 组件占位符文本，如果为空则使用默认规则生成
- `props`: JSON 格式的组件自定义属性，会与默认属性合并
- `remark`: 组件提示信息，用于表单的 info 属性

## 工作原理

### 1. 后端职责（简化）

后端只负责：

- 存储配置数据（包括自定义 placeholder 和 props）
- 提供原始配置数据给前端
- 不再处理组件属性逻辑

```php
// Entity 只返回原始数据
public function getGroupConfigs(string $group): array
{
    return $this->order(['sort' => 'asc', 'id' => 'asc'])
        ->where('group', $group)
        ->select()
        ->toArray();
}
```

### 2. 前端职责（增强）

前端负责：

- 生成默认组件属性
- 合并自定义属性和默认属性
- 处理占位符逻辑
- 动态处理特殊属性（如 upload 的 headers）

```typescript
// 获取组件属性的完整流程
export const getComponentProps = (config: System.Config): any => {
  // 1. 获取默认属性
  const defaultProps = getDefaultComponentProps(config);

  // 2. 获取自定义属性
  const customProps = config.props || {};

  // 3. 处理占位符
  const placeholder = config.placeholder || getDefaultPlaceholder(config);

  // 4. 合并属性（自定义属性覆盖默认属性）
  const mergedProps = {
    ...defaultProps,
    ...customProps,
    placeholder,
  };

  // 5. 特殊处理（如 upload 的动态 headers）
  if (config.component === "upload" && mergedProps.action) {
    mergedProps.headers = {
      ...mergedProps.headers,
      Authorization: `Bearer ${getToken()}`,
    };
  }

  return mergedProps;
};
```

## 使用示例

### 示例 1：使用默认配置

```json
{
  "key": "site_name",
  "title": "网站名称",
  "component": "input",
  "placeholder": null,
  "props": null,
  "remark": "请输入网站的显示名称"
}
```

前端处理后：

```javascript
{
  placeholder: "请输入网站名称",
  info: "请输入网站的显示名称"
}
```

### 示例 2：自定义配置

```json
{
  "key": "upload_max_size",
  "title": "最大上传大小",
  "component": "inputNumber",
  "placeholder": "请输入文件大小限制",
  "props": {
    "min": 1,
    "max": 100,
    "step": 1,
    "suffix": "MB"
  },
  "remark": "单个文件的最大上传大小限制"
}
```

前端处理后：

```javascript
{
  min: 1,           // 自定义属性
  max: 100,         // 自定义属性
  step: 1,          // 自定义属性
  suffix: "MB",     // 自定义属性
  style: { width: '100%' },  // 默认属性
  placeholder: "请输入文件大小限制",  // 自定义 placeholder
  info: "单个文件的最大上传大小限制"  // remark 作为 info
}
```

### 示例 3：上传组件

```json
{
  "key": "logo",
  "title": "网站Logo",
  "component": "upload",
  "placeholder": null,
  "props": {
    "limit": 1,
    "accept": "image/*",
    "listType": "picture-card"
  },
  "remark": "建议尺寸：200x60px"
}
```

前端处理后：

```javascript
{
  action: "/upload/image",     // 默认属性
  showFileList: true,          // 默认属性
  limit: 1,                    // 自定义属性（覆盖默认）
  accept: "image/*",           // 自定义属性
  listType: "picture-card",    // 自定义属性
  headers: { Authorization: "Bearer xxx" },  // 动态添加
  placeholder: "请输入网站Logo",  // 默认生成
  info: "建议尺寸：200x60px"    // remark 作为 info
}
```

## 优势

### 1. 职责分离清晰

- 后端专注于数据存储和业务逻辑
- 前端专注于用户界面和交互逻辑

### 2. 灵活性增强

- 可以轻松添加新的组件类型和默认属性
- 自定义属性可以精确控制组件行为
- 支持覆盖默认属性的部分或全部

### 3. 维护性提升

- 组件属性逻辑集中在前端管理
- 减少后端代码复杂度
- 便于前端开发人员调试和优化

### 4. 扩展性好

- 新增组件类型只需在前端添加默认属性
- 可以根据业务需求灵活扩展属性处理逻辑

## 迁移指南

### 1. 运行数据库迁移

```bash
cd /path/to/AndyAdminU
php8 think migrate:run
```

### 2. 更新现有配置（可选）

如果需要为现有配置添加自定义属性：

```php
// 示例：为上传组件添加自定义配置
$config = ConfigEntity::where('key', 'site_logo')->find();
$config->placeholder = '请上传网站Logo';
$config->props = json_encode([
    'accept' => 'image/*',
    'listType' => 'picture-card',
    'limit' => 1
]);
$config->save();
```

### 3. 测试验证

确保前端表单正确渲染组件属性，并验证配置保存功能正常。
