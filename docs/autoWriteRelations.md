# autoWriteRelations 功能使用文档

## 概述

`autoWriteRelations` 是一个自动处理模型关联数据的功能，能够在执行 CRUD 操作时自动维护关联表的数据。支持 ThinkPHP 的所有主要关联类型，提供智能的关联数据处理机制。

## 功能特性

- ✅ **智能关联类型检测**：自动识别并使用合适的 API 方法
- ✅ **全面的关联支持**：支持 hasOne、hasMany、belongsToMany 等关联类型
- ✅ **容错机制**：异常不会中断主流程，记录错误日志
- ✅ **数据一致性**：确保关联数据的完整性和一致性

## 支持的关联类型

### 1. 一对一关联 (hasOne/belongsTo)
- **创建**：使用 `save()` 方法
- **更新**：使用 `save()` 方法
- **删除**：使用 `delete()` 方法

### 2. 一对多关联 (hasMany)
- **创建**：使用 `save()`/`saveAll()` 方法
- **更新**：先 `delete()` 删除旧数据，再插入新数据（移除ID确保重新插入）
- **删除**：使用 `delete()` 方法

### 3. 多对多关联 (belongsToMany)
- **创建**：使用 `attach()` 方法
- **更新**：使用 `sync()` 方法同步关联
- **删除**：使用 `detach()` 方法

## 使用方法

### 1. 模型配置

在模型的 `getOptions()` 方法中启用功能：

```php
<?php
class CustomerTagGroup extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'field' => ['name', 'code', 'type', 'status'],
            // 启用自动关联写入，指定关联方法名
            'autoWriteRelations' => ['tags'], // 可以是多个关联：['tags', 'rules', 'categories']
        ];
    }

    // 定义关联方法
    public function tags()
    {
        return $this->hasMany(CustomerTag::class, 'group_id');
    }
}
```

### 2. 控制器使用

#### 创建数据
```php
// POST 数据示例
$data = [
    'name' => '标签组名称',
    'code' => 'group_001',
    'tags' => [
        ['tag_name' => '标签1', 'code' => 'tag001', 'sort' => 1],
        ['tag_name' => '标签2', 'code' => 'tag002', 'sort' => 2]
    ]
];

// 使用 storeBy 方法
$id = $model->storeBy($data);
// 或使用 createBy 方法
$id = $model->createBy($data);
```

#### 更新数据
```php
// PUT 数据示例
$data = [
    'name' => '更新后的标签组名称',
    'tags' => [
        ['id' => 1, 'tag_name' => '标签1', 'code' => 'tag001'], // 保留的标签
        ['tag_name' => '新标签', 'code' => 'tag003']  // 新增的标签
        // 注意：原有的标签2被删除了（不在数组中）
    ]
];

$result = $model->updateBy($id, $data);
```

#### 删除数据
```php
// 删除主记录时会自动清理关联数据
$result = $model->deleteBy($id);
```

## 数据格式规范

### 一对多关联数据格式
```php
// 单条记录
'relation_name' => [
    'field1' => 'value1',
    'field2' => 'value2'
]

// 多条记录
'relation_name' => [
    ['field1' => 'value1', 'field2' => 'value2'],
    ['field1' => 'value3', 'field2' => 'value4']
]
```

### 多对多关联数据格式
```php
// 简单关联（只有ID）
'relation_name' => [1, 2, 3]

// 复杂关联（包含中间表字段）
'relation_name' => [
    ['id' => 1, 'pivot_field' => 'value1'],
    ['id' => 2, 'pivot_field' => 'value2']
]
```

## 注意事项

### ⚠️ 重要提醒

1. **关联方法名称**
   - `autoWriteRelations` 中的名称必须与模型中定义的关联方法名完全一致
   - 区分大小写，建议使用小写和下划线

2. **数据结构**
   - 传入的关联数据必须是数组格式
   - 一对多关联支持单条记录（关联数组）和多条记录（二维数组）
   - 多对多关联推荐使用 ID 数组或包含 pivot 字段的数组

3. **字段过滤**
   - 关联数据不会被主模型的 `field` 配置过滤
   - 关联模型有自己的字段过滤规则

4. **事务处理**
   - 建议在控制器层面手动处理事务，确保数据一致性
   - 关联数据处理失败不会自动回滚主数据

5. **性能考虑**
   - 一对多关联更新时会删除所有旧数据再插入新数据
   - 大量数据时建议分批处理或考虑其他方案

### 🛡️ 错误处理

系统会自动捕获关联处理异常，记录错误日志但不中断主流程：

```php
// 错误日志示例
error_log("Unsupported relation type: SomeRelationType for relation: some_relation");
error_log("Error handling relation data for tags: Method not found");
```

## 最佳实践

### 1. 合理设计关联结构
```php
// ✅ 推荐：清晰的关联定义
public function tags()
{
    return $this->hasMany(CustomerTag::class, 'group_id');
}

// ❌ 避免：复杂的查询条件
public function tags()
{
    return $this->hasMany(CustomerTag::class, 'group_id')
        ->where('status', 1)
        ->where('deleted_at', null);
}
```

### 2. 数据验证
```php
// 在控制器中进行数据验证
public function store()
{
    $data = request()->param();
    
    // 验证主数据
    $this->validate($data, [
        'name' => 'require|max:50',
        'code' => 'require|unique:customer_tag_group'
    ]);
    
    // 验证关联数据
    if (isset($data['tags'])) {
        foreach ($data['tags'] as $tag) {
            $this->validate($tag, [
                'tag_name' => 'require|max:20',
                'code' => 'require'
            ]);
        }
    }
    
    return $this->model->storeBy($data);
}
```

### 3. 明确的数据结构
```php
// ✅ 推荐：明确的数据结构
$data = [
    'name' => '标签组',
    'tags' => [
        ['tag_name' => '标签1', 'code' => 'unique_code_1'],
        ['tag_name' => '标签2', 'code' => 'unique_code_2']
    ]
];

// ❌ 避免：模糊的数据结构
$data = [
    'name' => '标签组',
    'tags' => 'tag1,tag2,tag3' // 字符串格式需要手动解析
];
```

## 故障排除

### 常见问题

1. **关联数据没有保存**
   - 检查 `autoWriteRelations` 配置是否正确
   - 确认关联方法名称拼写正确
   - 验证传入的数据格式是否符合要求

2. **更新时旧数据没有删除**
   - 确认使用的是 `updateBy` 方法
   - 检查关联类型是否为 hasMany
   - 查看错误日志确认是否有异常

3. **多对多关联无法同步**
   - 确认中间表结构正确
   - 检查传入的数据是否包含正确的 ID
   - 验证 belongsToMany 关联定义

### 调试技巧

1. **启用日志记录**
```php
// 在配置中启用数据库日志
'database' => [
    'log_sql' => true,
    'log_level' => 'debug'
]
```

2. **添加调试信息**
```php
// 在关联处理前后添加日志
protected function handleRelationData($model, string $relation, array $relationData, string $operation): void
{
    \think\facade\Log::info("Processing relation: $relation, operation: $operation", [
        'data' => $relationData
    ]);
    
    // ... 原有代码
}
```

## 版本历史

- **v2.0**: 重构支持所有关联类型，添加智能类型检测
- **v1.1**: 修复 hasMany 关联更新时的删除问题
- **v1.0**: 初始版本，基础功能实现

---

> 💡 **提示**：建议在开发环境充分测试后再在生产环境使用此功能。如遇到问题，请查看错误日志并参考本文档进行排查。