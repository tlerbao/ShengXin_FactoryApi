# AndyAuth 认证系统文档

## 目录

- [概述](#概述)
- [安装与配置](#安装与配置)
  - [配置文件结构](#配置文件结构)
  - [Guards 与 Providers](#guards-与-providers)
- [基本使用](#基本使用)
  - [用户登录](#用户登录)
  - [获取当前用户](#获取当前用户)
  - [退出登录](#退出登录)
  - [权限验证](#权限验证)
- [高级功能](#高级功能)
  - [切换守卫](#切换守卫)
  - [自定义字段](#自定义字段)
  - [忽略密码验证](#忽略密码验证)
  - [JWT Token 刷新](#jwt-token刷新)
- [扩展系统](#扩展系统)
  - [扩展 Guards](#扩展guards)
  - [扩展 Providers](#扩展providers)
  - [OAuth2 集成最佳实践](#oauth2集成最佳实践)

## 概述

AndyAuth 是一个多门面认证管理类，支持多种认证方式（JWT、Session 等）和多种用户提供者。它提供了灵活且强大的用户认证系统，可以轻松扩展以支持更多认证方式。

**核心特性**：

- 多守卫机制：支持多种认证方式（JWT、Session 等）
- 多提供者：支持多种用户数据源（ORM、原生数据库等）
- 事件驱动：记录登录日志和认证事件
- 灵活配置：可根据不同需求进行扩展
- 权限集成：支持角色和权限验证

## 安装与配置

### 配置文件结构

在`config/andy.php`中配置认证系统：

```php
return [
    'auth' => [
        'default' => [
            'guard' => 'web'  // 默认守卫名称
        ],
        'guards' => [
            'web' => [  // Web守卫使用session认证
                'driver' => 'session',
                'provider' => 'users'
            ],
            'api' => [  // API守卫使用JWT认证
                'driver' => 'jwt',
                'provider' => 'users'
            ],
            'admin' => [  // 管理员守卫
                'driver' => 'jwt',
                'provider' => 'admins'
            ]
        ],
        'providers' => [
            'users' => [  // 用户提供者
                'driver' => 'orm',
                'model' => '\app\common\model\User'
            ],
            'admins' => [  // 管理员提供者
                'driver' => 'database',
                'table' => 'admin_users',
                'connection' => 'mysql'
            ]
        ]
    ],
    'super_admin' => [1, 2]  // 超级管理员ID列表
];
```

### Guards 与 Providers

**Guards（守卫）**：负责如何保持和验证用户认证状态

- `session`: 使用会话保持认证状态
- `jwt`: 使用 JWT 令牌保持认证状态

**Providers（提供者）**：负责从哪里获取和验证用户数据

- `orm`: 使用 ORM 模型获取用户数据
- `database`: 使用数据库连接直接获取用户数据

## 基本使用

### 用户登录

```php
// 控制器中
public function login()
{
    $credentials = [
        'mobile' => $this->request->param('mobile'),
        'password' => $this->request->param('password')
    ];

    try {
        // 使用默认守卫尝试登录
        $token = app('AndyAuth')->attempt($credentials);

        return json([
            'code' => 200,
            'message' => '登录成功',
            'data' => ['token' => $token]
        ]);
    } catch (LoginFailedException $e) {
        return json([
            'code' => 401,
            'message' => $e->getMessage()
        ]);
    }
}

// 使用特定守卫
$token = app('AndyAuth')->guard('admin')->attempt($credentials);
```

### 获取当前用户

```php
// 获取当前认证用户
$user = app('AndyAuth')->user();

// 检查用户是否已认证
if (app('AndyAuth')->check()) {
    // 用户已登录
}

// 检查用户是否未认证
if (app('AndyAuth')->guest()) {
    // 用户未登录
}
```

### 退出登录

```php
// 用户登出
app('AndyAuth')->logout();
```

### 权限验证

```php
// 检查用户是否有特定角色
if (app('AndyAuth')->hasRole('admin')) {
    // 用户有admin角色
}

// 检查用户是否有多个角色中的任一个（OR关系）
if (app('AndyAuth')->hasRole(['admin', 'editor'])) {
    // 用户是admin或editor
}

// 检查用户是否有特定权限
if (app('AndyAuth')->can('user:create')) {
    // 用户有创建用户的权限
}

// 检查用户是否是超级管理员
if (app('AndyAuth')->isSuperAdmin()) {
    // 用户是超级管理员
}
```

## 高级功能

### 切换守卫

```php
// 切换到API守卫
$auth = app('AndyAuth')->guard('api');

// 链式调用
$token = app('AndyAuth')
    ->guard('admin')
    ->attempt($credentials);
```

### 自定义字段

```php
// 自定义用户名和密码字段
$token = app('AndyAuth')
    ->username('email')  // 使用email作为用户名
    ->password('pass')   // 使用pass作为密码字段
    ->attempt([
        'email' => 'user@example.com',
        'pass' => '123456'
    ]);
```

### 忽略密码验证

```php
// 忽略密码验证，只验证用户存在性
$token = app('AndyAuth')
    ->ignorePasswordVerify()
    ->attempt(['mobile' => '13800138000']);
```

### JWT Token 刷新

```php
// 刷新JWT令牌
try {
    $newToken = app('AndyAuth')->guard('api')->refresh();
    return json(['token' => $newToken]);
} catch (FailedException $e) {
    return json(['error' => $e->getMessage()]);
}
```

## 扩展系统

### 扩展 Guards

要添加新的守卫类型（如 OAuth2），需要：

1. 在`supportedDrivers`数组中添加新的驱动名称
2. 创建实现该驱动的方法

```php
// 扩展类
class ExtendedAuth extends AndyAuth
{
    // 添加OAuth2到支持的驱动列表
    protected array $supportedDrivers = ['jwt', 'session', 'oauth2'];

    // 实现OAuth2认证方法
    protected function oauth2(Model $user): array
    {
        // 实现OAuth2认证逻辑
        $token = $this->generateOAuth2Token($user);

        return [
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'],
            'expires_in' => 7200
        ];
    }

    // OAuth2令牌生成逻辑
    protected function generateOAuth2Token(Model $user): array
    {
        // 实现生成OAuth2令牌的逻辑
        return [
            'access_token' => 'access_token_value',
            'refresh_token' => 'refresh_token_value'
        ];
    }
}
```

### 扩展 Providers

要添加新的用户提供者，需要：

1. 在`supportedProviders`数组中添加新的提供者名称
2. 创建实现该提供者的方法

```php
// 扩展类
class ExtendedAuth extends AndyAuth
{
    // 添加redis到支持的提供者列表
    protected array $supportedProviders = ['orm', 'database', 'redis'];

    // 实现Redis用户提供者
    protected function redis(array $credentials)
    {
        $provider = $this->getProvider();
        $redis = app('redis');
        $userKey = 'user:' . ($credentials[$this->username] ?? '');

        if (!$redis->exists($userKey)) {
            return null;
        }

        $userData = $redis->hgetall($userKey);
        $modelClass = $provider['model'];
        $model = new $modelClass();

        return $model->data($userData);
    }
}
```

### OAuth2 集成最佳实践

基于之前的讨论，以下是集成 OAuth2 认证（如微信登录）的最佳实践：

#### 1. 功能分离原则

创建专门的 OAuth 信息获取方法，与用户创建逻辑分离：

```php
/**
 * 获取微信OAuth信息
 *
 * @param string $code 微信授权码
 * @return array 包含OAuth信息的数组
 */
public function getWechatOAuthInfo(string $code): array
{
    try {
        // 1. 交换授权码获取访问令牌
        $tokenResponse = Http::get('https://api.weixin.qq.com/sns/oauth2/access_token', [
            'appid' => config('andy.wechat.app_id'),
            'secret' => config('andy.wechat.app_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code'
        ])->json();

        if (isset($tokenResponse['errcode']) && $tokenResponse['errcode'] != 0) {
            throw new FailedException('微信授权失败: ' . ($tokenResponse['errmsg'] ?? '未知错误'));
        }

        // 2. 获取用户信息
        $userInfo = Http::get('https://api.weixin.qq.com/sns/userinfo', [
            'access_token' => $tokenResponse['access_token'],
            'openid' => $tokenResponse['openid'],
            'lang' => 'zh_CN'
        ])->json();

        // 3. 触发事件，以便其他模块可以监听并处理
        Event::trigger(new WechatAuthEvent($userInfo));

        // 4. 返回原始信息，不处理用户创建
        return [
            'oauth_info' => $userInfo,
            'raw_response' => $tokenResponse
        ];
    } catch (\Exception $e) {
        throw new FailedException('获取微信用户信息失败: ' . $e->getMessage());
    }
}
```

#### 2. 用户提供者接口

```php
/**
 * OAuth用户提供者接口
 */
interface OAuthUserProvider
{
    /**
     * 根据OAuth信息查找用户
     */
    public function findUser(array $oauthInfo): ?Model;

    /**
     * 创建用户
     */
    public function createUser(array $oauthInfo): Model;

    /**
     * 更新用户信息
     */
    public function updateUserInfo(Model $user, array $oauthInfo): Model;

    /**
     * 决定是否应自动创建用户
     */
    public function shouldCreateUser(array $oauthInfo): bool;
}
```

#### 3. 模块特定实现

```php
/**
 * 管理模块微信用户提供者
 */
class AdminWechatUserProvider implements OAuthUserProvider
{
    public function findUser(array $oauthInfo): ?Model
    {
        // 根据openid查找用户
        return User::where('wechat_openid', $oauthInfo['openid'])->find();
    }

    public function createUser(array $oauthInfo): Model
    {
        // 创建新用户
        return User::create([
            'nickname' => $oauthInfo['nickname'],
            'avatar' => $oauthInfo['headimgurl'],
            'wechat_openid' => $oauthInfo['openid'],
            'wechat_unionid' => $oauthInfo['unionid'] ?? '',
            'status' => 1
        ]);
    }

    public function updateUserInfo(Model $user, array $oauthInfo): Model
    {
        // 更新用户信息
        $user->save([
            'nickname' => $oauthInfo['nickname'],
            'avatar' => $oauthInfo['headimgurl']
        ]);

        return $user;
    }

    public function shouldCreateUser(array $oauthInfo): bool
    {
        // 管理模块允许自动创建用户
        return true;
    }
}

/**
 * 客户模块微信用户提供者（不自动创建用户）
 */
class ClientWechatUserProvider implements OAuthUserProvider
{
    public function shouldCreateUser(array $oauthInfo): bool
    {
        // 客户模块不允许自动创建用户
        return false;
    }

    // 其他方法实现...
}
```

#### 4. 控制器实现

```php
/**
 * 微信登录控制器
 */
class WechatLoginController
{
    protected $auth;
    protected $userProvider;

    public function __construct(AndyAuth $auth, OAuthUserProvider $userProvider)
    {
        $this->auth = $auth;
        $this->userProvider = $userProvider;
    }

    public function login()
    {
        $code = request()->param('code');

        try {
            // 1. 获取OAuth信息
            $oauthInfo = $this->auth->getWechatOAuthInfo($code);

            // 2. 查找用户
            $user = $this->userProvider->findUser($oauthInfo['oauth_info']);

            // 3. 根据业务需求决定是否创建用户
            if (!$user && $this->userProvider->shouldCreateUser($oauthInfo['oauth_info'])) {
                $user = $this->userProvider->createUser($oauthInfo['oauth_info']);
            } elseif ($user) {
                // 4. 更新用户信息
                $user = $this->userProvider->updateUserInfo($user, $oauthInfo['oauth_info']);
            } elseif (!$user) {
                // 5. 处理用户不存在且不应创建的情况
                throw new LoginFailedException('用户不存在，请联系管理员');
            }

            // 6. 生成应用token
            $token = $this->auth->guard('wechat')
                ->ignorePasswordVerify()
                ->attempt(['id' => $user->id]);

            return json([
                'code' => 200,
                'message' => '登录成功',
                'data' => ['token' => $token, 'user' => $user]
            ]);
        } catch (\Exception $e) {
            return json([
                'code' => 401,
                'message' => $e->getMessage()
            ]);
        }
    }
}
```

#### 5. 依赖注入配置

```php
// 根据当前域名/模块自动解析合适的提供者
$this->app->bind(OAuthUserProvider::class, function($app) {
    $module = app()->http->getName();

    switch ($module) {
        case 'admin':
            return $app->make(AdminWechatUserProvider::class);
        case 'client':
            return $app->make(ClientWechatUserProvider::class);
        default:
            return $app->make(DefaultWechatUserProvider::class);
    }
});
```

此架构的优势：

1. **关注点分离**：认证流程与用户创建/更新逻辑分离
2. **模块化**：不同模块可以有不同的用户处理策略
3. **可扩展性**：易于添加新的 OAuth 提供商或认证策略
4. **一致性**：统一的认证流程和接口
5. **灵活性**：可根据业务需求决定是否创建用户

通过这种方式，认证系统保持了其核心功能的独立性，同时为不同模块提供了定制化的能力。
