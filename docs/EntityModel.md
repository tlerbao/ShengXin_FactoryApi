# ThinkPHP ORM 实体模型总结

## 概述

ThinkPHP ORM 4.0 版本引入了实体模型（Entity）这一新特性，实现了模型层的分层设计。实体模型使模型层更加清晰，将数据定义、展示、处理及业务逻辑与数据查询、关联和持久化分离。

## 实体模型设计理念

- **模型分层**：将传统的 Model 拆分为两部分
  - **仓储模型(Repository)**：负责数据的查询、关联、事件和持久化操作
  - **实体模型(Entity)**：负责数据定义、展示、处理及业务逻辑

## 实体模型主要特点

1. **轻量化数据对象**：专注于数据表示与业务逻辑
2. **优化数据存取性能**：通过独特的数据存取机制提高性能
3. **视图模型设计**：可以实现更灵活的数据展示层
4. **避免数据属性冲突**：使用 WeakMap 对象解决属性冲突问题
5. **支持模型分层设计**：使代码结构更清晰合理

## 使用方式

### 基本用法

```php
// 定义实体类
namespace app\entity;
use think\Entity;

class User extends Entity {
    // 可以添加业务逻辑方法
    public function register($data) {
        $this->save($data);
    }
}

// 在控制器中使用
namespace app\controller;
use app\entity\User;

class Index {
    public function register(Request $request) {
        $data = $this->getUserData();
        $user = new User();
        $user->register($data);
        return $this->responseSuccess();
    }
}
```

### 自动关联

当定义了 Entity 类后，ThinkPHP 会自动关联到对应的 Model：

```php
// 如果定义了app\entity\Blog类
// 查询结果会自动变成app\entity\Blog实例
$blog = \app\model\Blog::find(1);
```

## 热插拔机制

实体模型采用类似"热插拔"机制：

- 定义 Entity 类后，自动对 Model 进行功能拆分
- Model 的部分功能会被 Entity 自动接管
- 删除 Entity 后，Model 会自动恢复完整功能

## 应用场景

- 大型项目需要清晰的层次划分
- 业务逻辑复杂的应用
- 需要高度灵活的数据表示层
- 团队协作开发，需要明确的责任划分

## 安装与兼容性

```
composer require topthink/think-orm:4.0
```

4.0 版本完全兼容 3.0 版本，无需担心升级兼容问题。

## 结论

ThinkPHP ORM 4.0 的实体模型是一种优秀的模型分层设计，它将数据处理与业务逻辑分离，使代码更加清晰、易于维护。在大型项目中特别有用，能有效管理日益复杂的模型层。
