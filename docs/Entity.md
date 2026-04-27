# ThinkORM 实体模型（Entity）详解

## 1. 核心概念

实体模型是 ThinkORM 中的一种设计模式，用于分离业务逻辑和数据操作。

- **实体模型(Entity)**: 专注于业务属性和业务逻辑
- **数据模型(Model)**: 专注于数据库操作和数据持久化

实体模型不负责数据查询和持久化，如果使用实体模型进行查询和保存操作的时候会自动调用对应 Model 进行实际的数据操作。

### 1.1 工作原理

- **职责分离**：Entity 负责业务逻辑，Model 负责数据操作
- **自动转发**：当调用 Entity 的数据库相关方法时，Entity 会通过魔术方法将请求转发给关联的 Model 执行
- **透明代理**：从外部看，你好像在直接操作 Entity，但实际上是 Model 在后台完成了工作

### 1.2 映射关系

Entity 和 Model 之间的映射关系是**半双向**的：

#### Entity 到 Model 的映射（完全支持）

- Entity 可以使用所有 Model 的方法和属性
- 当调用 Entity 的查询/保存方法时，会自动委托给对应的 Model 执行
- 通过`__call`和`__callStatic`魔术方法实现

#### Model 到 Entity 的映射（部分支持）

- 当 Model 发现有对应的 Entity 类存在时，查询结果会自动"升级"为 Entity 对象
- Model 不能直接调用 Entity 中定义的特殊业务方法

## 2. 职责区分

### 2.1 Model 应该包含

```php
class User extends Model
{
    // 数据库配置
    protected $connection = 'mysql';
    protected $name = 'user';
    protected $pk = 'id';

    // 字段定义
    protected $type = ['birthday' => 'datetime'];
    protected $autoWriteTimestamp = true;

    // 关联关系
    public function posts()
    {
        return $this->hasMany(Post::class);
    }

    // 修改器和获取器
    public function setPasswordAttr($value)
    {
        return password_hash($value, PASSWORD_DEFAULT);
    }

    // 查询范围
    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
```

### 2.2 Entity 应该包含

```php
class User extends Entity
{
    // 指定对应的模型类
    protected function getOptions(): array
    {
        return [
            'model_class' => \app\model\User::class,
        ];
    }

    // 业务方法
    public function changePassword(string $newPassword, string $oldPassword): bool
    {
        if (!$this->verifyPassword($oldPassword)) {
            throw new \Exception('原密码错误');
        }

        $this->password = $newPassword;
        return $this->save();
    }

    // 业务逻辑
    public function verifyPassword(string $password): bool
    {
        return password_verify($password, $this->password);
    }

    // 复杂业务规则
    public function canPublishArticle(): bool
    {
        return $this->is_verified && $this->article_count < 10;
    }
}
```

## 3. 使用实例

### 3.1 自动返回 Entity 对象的工作流程

当执行 Model 查询时，如果存在对应的 Entity：

```php
// 通过Model查询
$blog = \app\model\Blog::find(1);

// 实际返回的是Entity对象
// 可以直接调用Entity中的业务方法
$summary = $blog->generateSummary(150);
$readingMinutes = $blog->readingTime();

// 同时还能使用Model定义的关联关系
$author = $blog->author;
$comments = $blog->comments;
```

内部工作原理：

1. ThinkORM 执行`\app\model\Blog::find(1)`
2. 检查是否存在`\app\entity\Blog`类
3. 如果存在，创建 Blog 模型实例和 Blog 实体实例
4. 将模型实例传入实体构造函数
5. 返回实体对象而非模型对象

### 3.2 自定义目录结构

如果 Entity 不在默认的`app\entity`命名空间，需要在 Model 中指定：

```php
// 在Model中指定Entity
class Brand extends Model
{
    protected $entityClass = '\\app\\common\\entity\\Brand';

    // 或通过getOptions方法指定
    protected function getOptions(): array
    {
        return [
            'entityClass' => '\\app\\common\\entity\\Brand',
        ];
    }
}
```

也可以创建基础模型类自动处理映射：

```php
abstract class AndyModel extends Model
{
    protected function getOptions(): array
    {
        $className = basename(str_replace('\\', '/', get_class($this)));
        return [
            'entityClass' => "\\app\\common\\entity\\{$className}",
        ];
    }
}
```

## 4. 最佳实践

### 4.1 直接使用 Entity

在控制器中应直接使用 Entity，而不是 Model：

```php
// 正确的做法
$user = \app\entity\User::find(1);
if ($user->canPublishArticle()) {
    // ...
}

// 不推荐的做法
$user = \app\model\User::find(1);
```

### 4.2 多模块应用

在多模块应用中，每个模块直接使用自己的 Entity：

```php
// 在admin模块控制器中
$brand = \app\admin\entity\Brand::find(1);

// 在api模块控制器中
$brand = \app\api\entity\Brand::find(1);
```

### 4.3 Entity 与 Model 的自动对应

Entity 可以通过自定义基类自动关联到 Model：

```php
abstract class AndyEntity extends Entity
{
    protected function getOptions(): array
    {
        $className = basename(str_replace('\\', '/', get_class($this)));
        return [
            'model_class' => "\\app\\common\\model\\{$className}",
        ];
    }
}
```

## 5. 重要结论

- Entity 可以完成 Model 的全部工作，不存在需要直接调用 Model 的情况
- 所有数据操作请求都会自动转发给关联的 Model 执行
- Entity 提供了业务逻辑的集中地，让代码更符合领域驱动设计思想
- 最佳实践是始终通过 Entity 进行所有操作，同时利用业务逻辑能力和数据操作能力
