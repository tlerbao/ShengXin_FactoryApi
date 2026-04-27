<?php

declare(strict_types=1);

namespace app\common\support;


use app\common\enums\CodeEnum;
use app\common\enums\StatusEnum;
use app\common\exceptions\FailedException;
use app\common\exceptions\LoginFailedException;
use app\common\event\LoginLogEvent;
use app\common\utils\Helper;
use thans\jwt\facade\JWTAuth;
use think\Entity;
use think\facade\Session;
use think\facade\Log;
use think\facade\Event;
use think\facade\Config;
use think\facade\Request;
use think\facade\Db;
use think\helper\Str;
use think\Model;

/**
 * 多门面认证管理类
 * 
 * 支持多种认证方式（JWT、Session等）和多种用户提供者
 */
class AndyAuth
{
    /**
     * 配置信息
     * 
     * @var array
     */
    protected array $config;

    /**
     * 当前使用的守卫
     * 
     * @var string
     */
    protected string $guard;

    /**
     * 用户名字段
     * 
     * @var string
     */
    protected string $username = 'mobile';

    /**
     * 密码字段
     * 
     * @var string
     */
    protected string $password = 'password';

    /**
     * 用户缓存
     * 
     * @var array
     */
    protected array $userCache = [];

    /**
     * 是否校验密码
     * 
     * @var bool
     */
    protected bool $checkPassword = true;

    /**
     * 认证驱动实例缓存
     * 
     * @var array
     */
    protected array $driverInstances = [];

    /**
     * 支持的认证驱动
     * 
     * @var array
     */
    protected array $supportedDrivers = ['jwt', 'session'];

    /**
     * 支持的提供者驱动
     * 
     * @var array
     */
    protected array $supportedProviders = ['orm', 'database'];

    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->config = Config::get('andy.auth', []);

        if (empty($this->config)) {
            throw new FailedException('认证配置不存在，请检查 andy.auth 配置项');
        }

        $defaultGuard = $this->config['default']['guard'] ?? 'admin';
        $this->guard = $defaultGuard;

        // 初始化验证
        $this->validateConfig();
    }

    /**
     * 验证配置有效性
     * 
     * @throws FailedException
     */
    protected function validateConfig(): void
    {
        if (!isset($this->config['guards']) || !is_array($this->config['guards'])) {
            throw new FailedException('认证配置错误：guards 配置不存在或格式错误');
        }

        if (!isset($this->config['providers']) || !is_array($this->config['providers'])) {
            throw new FailedException('认证配置错误：providers 配置不存在或格式错误');
        }

        if (!isset($this->config['guards'][$this->guard])) {
            throw new FailedException("认证配置错误：默认守卫 [{$this->guard}] 未配置");
        }
    }

    /**
     * 设置认证守卫
     *
     * @param string $guard 守卫名称
     * @return $this
     * @throws FailedException
     */
    public function guard(string $guard): self
    {
        if (!isset($this->config['guards'][$guard])) {
            throw new FailedException("认证守卫 [{$guard}] 不存在");
        }

        $this->guard = $guard;

        return $this;
    }

    /**
     * 尝试认证用户，处理所有可能的异常
     *
     * @param array $credentials 认证凭据
     * @return mixed 认证成功后的结果（通常是token或true）
     */
    public function attempt(array $credentials)
    {
        $loginUsername = $credentials[$this->username] ?? '';
        $user = null;

        try {
            // 首先通过驱动查找用户（ORM或Database）
            $user = $this->authenticate($credentials);

            // 检查用户是否存在
            if (!$user) {
                throw new LoginFailedException('用户不存在');
            }

            // 检查用户状态
            if ($user->status == StatusEnum::DISABLE) {
                throw new LoginFailedException("该用户已被禁用|{$loginUsername}", CodeEnum::USER_FORBIDDEN->value);
            }

            // 验证密码
            if ($this->checkPassword) {
                $passwordField = $credentials[$this->password] ?? null;

                if (!$passwordField || !password_verify($passwordField, $user->password)) {
                    throw new LoginFailedException("登录失败，密码错误|{$loginUsername}");
                }
            }

            // 获取认证驱动并执行登录
            $driver = $this->getDriver();
            $result = $this->$driver($user);

            // 记录登录成功日志
            $this->recordLoginLog([
                'user_id' => $user->id,
                'username' => $loginUsername,
                'status' => 1
            ]);

            return $result;
        } catch (LoginFailedException $e) {
            // 记录登录失败日志
            $logData = [
                'username' => $loginUsername,
                'status' => 2,
                'failure_reason' => $e->getMessage()
            ];

            // 如果已经获取到用户对象，添加用户ID
            if ($user && isset($user->id)) {
                $logData['user_id'] = $user->id;
            }

            // 记录登录失败日志
            $this->recordLoginLog($logData);

            // 继续抛出异常，以便控制器处理
            throw $e;
        } catch (\Exception $e) {
            // 记录系统错误导致的登录失败
            $logData = [
                'username' => $loginUsername,
                'status' => 2,
                'failure_reason' => '系统错误: ' . $e->getMessage()
            ];

            // 如果有用户ID，添加到日志数据中
            if ($user && isset($user->id)) {
                $logData['user_id'] = $user->id;
            }

            $this->recordLoginLog($logData);

            // 将系统异常包装为登录异常
            throw new LoginFailedException('登录失败: ' . $e->getMessage());
        }
    }

    /**
     * 记录登录日志
     *
     * @param array $data 日志数据
     * @return void
     */
    protected function recordLoginLog(array $data): void
    {
        try {
            // 获取客户端信息
            $request = Request::instance();
            $agent = $request->header('user-agent');
            $ip = $request->ip();

            // 使用Helper类解析浏览器和操作系统信息
            $browser = Helper::getBrowser($agent);
            $os = Helper::getOS($agent);
            $deviceType = Helper::getDeviceType($agent);

            // 获取IP地理位置
            $location = Helper::getIpLocation($ip);

            // 合并数据
            $data = array_merge($data, [
                'login_ip' => $ip,
                'browser' => $browser,
                'os' => $os,
                'device_type' => $deviceType,
                'location' => $location,
                'login_time' => time(),
                'guard' => $this->guard
            ]);

            // 触发登录日志事件
            Event::trigger(new LoginLogEvent($data));
        } catch (\Exception $e) {
            // 记录错误但不中断认证流程
            Log::error('登录日志记录失败：' . $e->getMessage());
        }
    }

    /**
     * 获取当前认证用户
     *
     * @return Model|null
     * @throws FailedException
     */
    public function user()
    {
        // 如果缓存中存在，则直接返回
        if (isset($this->userCache[$this->guard])) {
            return $this->userCache[$this->guard];
        }

        $driver = $this->getDriver();
        $user = null;

        try {
            switch ($driver) {
                case 'jwt':
                    $user = $this->retrieveUserFromJwt();
                    break;
                case 'session':
                    $user = $this->retrieveUserFromSession();
                    break;
                default:
                    throw new FailedException("不支持的认证驱动: {$driver}");
            }
        } catch (\Exception $e) {
            return null;
        }

        // 缓存用户信息
        $this->userCache[$this->guard] = $user;

        return $user;
    }

    /**
     * 从JWT中获取用户
     * 
     * @return Model|null
     */
    protected function retrieveUserFromJwt()
    {
        try {
            $payload = JWTAuth::auth();
            $key = $this->jwtKey();

            if (!isset($payload[$key])) {
                return null;
            }

            $model = app($this->getProvider()['model']);
            return $model->where($model->getPk(), $payload[$key])->find();
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 从Session中获取用户
     * 
     * @return Model|null
     */
    protected function retrieveUserFromSession()
    {
        return Session::get($this->sessionUserKey());
    }

    /**
     * 检查用户是否已认证
     *
     * @return bool
     */
    public function check(): bool
    {
        return $this->user() !== null;
    }

    /**
     * 检查用户是否未认证
     *
     * @return bool
     */
    public function guest(): bool
    {
        return !$this->check();
    }

    /**
     * 用户登出
     *
     * @return bool
     */
    public function logout(): bool
    {
        $user = $this->user();

        try {
            $driver = $this->getDriver();

            switch ($driver) {
                case 'jwt':
                    // 可选：将当前token加入黑名单
                    if (method_exists(JWTAuth::class, 'invalidate')) {
                        JWTAuth::invalidate(JWTAuth::token()->get());
                    }
                    break;
                case 'session':
                    Session::delete($this->sessionUserKey());
                    break;
                default:
                    throw new FailedException("不支持的认证驱动: {$driver}");
            }

            // 清除用户缓存
            unset($this->userCache[$this->guard]);

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 刷新Token（仅适用于JWT）
     *
     * @return string|null
     * @throws FailedException
     */
    public function refresh(): ?string
    {
        if ($this->getDriver() !== 'jwt') {
            throw new FailedException('仅JWT认证支持刷新Token');
        }

        try {
            return JWTAuth::refresh();
        } catch (\Exception $e) {
            throw new FailedException('Token刷新失败: ' . $e->getMessage());
        }
    }

    /**
     * 使用JWT实现认证
     *
     * @param Model $user
     * @return string JWT token
     */
    protected function jwt(Model|Entity $user): string
    {
        $customClaims = $this->getCustomClaims($user);
        $token = JWTAuth::builder(array_merge([$this->jwtKey() => $user->id], $customClaims));
        JWTAuth::setToken($token);

        return $token;
    }

    /**
     * 获取自定义JWT声明
     * 
     * @param Model $user
     * @return array
     */
    protected function getCustomClaims(Model|Entity $user): array
    {
        // 默认只包含守卫信息
        $claims = [
            'guard' => $this->guard
        ];

        // 可以在子类中扩展此方法，添加更多自定义声明

        return $claims;
    }

    /**
     * 使用Session实现认证
     *
     * @param Model $user
     * @return bool
     */
    protected function session(Model $user): bool
    {
        Session::set($this->sessionUserKey(), $user);
        return true;
    }

    /**
     * 获取Session用户键名
     *
     * @return string
     */
    protected function sessionUserKey(): string
    {
        return $this->guard . '_user';
    }

    /**
     * 获取JWT键名
     *
     * @return string
     */
    protected function jwtKey(): string
    {
        return $this->guard . '_id';
    }

    /**
     * 获取当前认证驱动
     *
     * @return string
     * @throws FailedException
     */
    protected function getDriver(): string
    {
        $guard = $this->config['guards'][$this->guard] ?? null;

        if (!$guard) {
            throw new FailedException("认证守卫 [{$this->guard}] 不存在");
        }

        $driver = $guard['driver'] ?? null;

        if (!$driver) {
            throw new FailedException("认证守卫 [{$this->guard}] 未指定驱动");
        }

        if (!in_array($driver, $this->supportedDrivers)) {
            throw new FailedException("不支持的认证驱动: {$driver}");
        }

        return $driver;
    }

    /**
     * 获取当前用户提供者配置
     *
     * @return array
     * @throws FailedException
     */
    protected function getProvider(): array
    {
        $guard = $this->config['guards'][$this->guard] ?? null;

        if (!$guard) {
            throw new FailedException("认证守卫 [{$this->guard}] 不存在");
        }

        $providerName = $guard['provider'] ?? null;

        if (!$providerName) {
            throw new FailedException("认证守卫 [{$this->guard}] 未指定提供者");
        }

        $provider = $this->config['providers'][$providerName] ?? null;

        if (!$provider) {
            throw new FailedException("用户提供者 [{$providerName}] 不存在");
        }

        if (!isset($provider['driver']) || !in_array($provider['driver'], $this->supportedProviders)) {
            throw new FailedException("不支持的用户提供者驱动: " . ($provider['driver'] ?? '未指定'));
        }

        return $provider;
    }

    /**
     * 根据凭据查找用户
     *
     * @param array $credentials
     * @return Model|null
     * @throws FailedException
     */
    protected function authenticate(array $credentials)
    {
        $provider = $this->getProvider();
        $driver = $provider['driver'];

        if (!method_exists($this, $driver)) {
            throw new FailedException("用户提供者方法 [{$driver}] 不存在");
        }
        return $this->$driver($credentials);
    }

    /**
     * 数据库用户提供者
     *
     * @param array $credentials
     * @return Model|null
     */
    protected function database(array $credentials)
    {
        // 获取提供者配置
        $provider = $this->getProvider();

        // 获取表名
        $table = $provider['table'] ?? 'users';

        // 构建查询条件
        $where = [];
        foreach ($credentials as $field => $value) {
            if ($field !== $this->password) {
                $where[$field] = $value;
            }
        }

        // 如果没有条件则返回null
        if (empty($where)) {
            return null;
        }

        // 执行查询
        $connection = $provider['connection'] ?? null;
        if ($connection) {
            $user = Db::connect($connection)->name($table)->where($where)->find();
        } else {
            $user = Db::name($table)->where($where)->find();
        }

        // 如果找不到用户返回null
        if (!$user) {
            return null;
        }

        // 将查询结果转为模型实例
        $modelClass = $provider['model'];
        $model = new $modelClass();
        return $model->data($user);
    }

    /**
     * ORM用户提供者
     *
     * @param array $credentials
     * @return Model|null
     */
    protected function orm(array $credentials)
    {
        $provider = $this->getProvider();
        $model = app($provider['model']);
        $conditions = $this->filter($credentials);

        if (empty($conditions)) {
            return null;
        }

        // 允许通过配置指定额外的查询条件
        $queryCallback = $provider['query_callback'] ?? null;

        if ($queryCallback && is_callable($queryCallback)) {
            $query = $model->where($conditions);
            $query = call_user_func($queryCallback, $query, $credentials);
            return $query->find();
        }

        return $model->where($conditions)->find();
    }

    /**
     * 过滤认证凭据，仅保留模型中存在的字段
     *
     * @param array $credentials
     * @return array
     */
    protected function filter(array $credentials): array
    {
        $where = [];
        $provider = $this->getProvider();
        $model = app($provider['model']);
        $fields = array_keys($model->getFields());

        foreach ($credentials as $field => $value) {
            if (in_array($field, $fields) && $field !== $this->password) {
                $where[$field] = $value;
            }
        }

        return $where;
    }

    /**
     * 设置用户名字段
     *
     * @param string $field
     * @return $this
     */
    public function username(string $field): self
    {
        $this->username = $field;
        return $this;
    }

    /**
     * 设置密码字段
     *
     * @param string $field
     * @return $this
     */
    public function password(string $field): self
    {
        $this->password = $field;
        return $this;
    }

    /**
     * 忽略密码验证
     *
     * @return $this
     */
    public function ignorePasswordVerify(): self
    {
        $this->checkPassword = false;
        return $this;
    }

    /**
     * 验证用户是否有指定角色
     *
     * @param string|array $roles
     * @return bool
     */
    public function hasRole($roles): bool
    {
        $user = $this->user();

        if (!$user || !method_exists($user, 'hasRole')) {
            return false;
        }

        return $user->hasRole($roles);
    }

    /**
     * 验证用户是否有指定权限
     *
     * @param string|array $permissions
     * @return bool
     */
    public function can($permissions): bool
    {
        $user = $this->user();

        if (!$user || !method_exists($user, 'can')) {
            return false;
        }

        return $user->can($permissions);
    }

    /**
     * 验证用户是否为超级管理员
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        $user = $this->user();

        if (!$user) {
            return false;
        }

        $superAdminIds = Config::get('andy.super_admin', []);

        return in_array($user->id, $superAdminIds);
    }
}
