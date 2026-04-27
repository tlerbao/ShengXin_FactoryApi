# ThinkORM 3.0 到 4.0 升级指南

## 主要变更

1. **属性设置方式**：推荐使用`getOptions`方法统一配置，替代原来的直接属性设置（已做兼容，可逐步调整）
2. **自动主键写入**：需改为更通用的自动写入方式
3. **虚拟模型**：继承改为`think\model\Virtual`
4. **时间字段处理**：时间字段可能返回`think\model\type\DateTime`对象（输出时会自动转为字符串）
5. **修改器触发**：修改器仅在写入数据前触发，赋值操作不会触发
6. **字段修改**：修改器中不应修改其他字段，应使用自动写入或事件机制
7. **init 方法**：不再支持静态方法定义
8. **invoke 方法**：请使用`invoke`助手函数替代

## 废弃或不建议功能

1. 无需定义主键`pk`和自增字段`autoInc`（会自动识别）
2. 无需定义`schema`属性（会自动获取）
3. 无需使用`json`属性定义 JSON 字段（会自动识别，text 类型字段可使用`type`属性定义为 json）
4. 时间字段类型会自动识别，无需定义
5. `serialize`类型已废弃（安全性原因），如需使用请自行添加修改器和获取器处理

## 模型属性定义最佳实践

### 属性定义方式选择

1. **getOptions 适用场景**：

   - 框架核心配置（如 createTime、updateTime、deleteTime）
   - 模型行为控制选项（如 autoWriteTimestamp、isPaginate、isSoftDelete）
   - 子类需要频繁覆盖的配置（如 perPage、sortField）
   - 全局共享的通用配置

2. **类属性适用场景**：
   - 模型特定的数据字段定义（如 field、schema）
   - 实例状态变量（模型内部状态跟踪）
   - 常量值（使用 const 定义）
   - 模型专有的功能配置（如 searchable、autoWriteRelations）

### 子类覆盖父类配置

在子类中覆盖父类 getOptions 配置的推荐方式：

```php
protected function getOptions(): array
{
    $options = parent::getOptions();
    $options['perPage'] = 20;         // 覆盖父类配置
    $options['isSoftDelete'] = false; // 禁用软删除
    return $options;
}
```

### 属性获取方式

虽然对于通过 getOptions 定义的属性，可以使用 `$this->属性名` 方式访问（兼容性设计），
但建议逐步改为使用 `$this->getOption('属性名')` 方式，以避免属性定义和数据字段的混淆。

### 混合使用建议

模型中可以混合使用两种方式，但应遵循一致的原则：

- 同一属性不要同时在 getOptions 和类属性中定义（以类属性优先）
- 配置类属性逐步迁移到 getOptions 中，保持清晰的职责分离
- 数据结构相关属性保留为类属性，便于直观理解模型结构
