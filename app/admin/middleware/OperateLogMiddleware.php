<?php

declare(strict_types=1);

namespace app\admin\middleware;

use app\admin\event\OperateLogEvent;
use app\common\enums\CodeEnum;
use think\facade\Event;
use think\facade\Request;
use think\facade\App;

/**
 * 操作日志中间件
 */
class OperateLogMiddleware
{
    /**
     * 请求开始时间
     * @var float
     */
    protected $requestStartAt;

    /**
     * 处理请求
     *
     * @param \think\Request $request
     * @param \Closure $next
     * @return \think\Response
     */
    public function handle($request, \Closure $next)
    {
        // 记录请求开始时间
        $this->requestStartAt = App::getInstance()->getBeginTime();

        // 获取路由信息并解析
        $rule = request()->rule()->getName();
        $routeInfo = $this->parseRouteInfo($rule);

        // 先执行请求
        $response = $next($request);

        // 获取路由信息
        $route = Request::baseUrl();

        // 记录操作日志
        $this->recordOperateLog(
            $routeInfo['module'],
            $routeInfo['controller'],
            $routeInfo['action'],
            $route,
            $response,
            $request
        );

        return $response;
    }

    /**
     * 解析路由信息，获取模块、控制器和动作
     * 
     * @param string $rule 路由规则
     * @return array 包含module、controller和action的数组
     */
    protected function parseRouteInfo(string $rule): array
    {
        // 默认值
        $controller = '';
        $action = '';
        $module = 'admin';

        // 处理两种不同的路由格式
        if (str_contains($rule, '/')) {
            // 格式为 app\admin\controller\permission\Brand/index
            [$controllerPath, $action] = explode('/', $rule);
            $controller = str_replace('app\admin\controller\\', '', $controllerPath);

            // 提取模块
            if (str_contains($controller, '\\')) {
                [$module, $controller] = explode('\\', $controller);
            }
        } elseif (str_contains($rule, '@')) {
            // 格式为 app\admin\controller\Index@index
            [$controllerPath, $action] = explode('@', $rule);
            $controller = str_replace('app\admin\controller\\', '', $controllerPath);

            // 提取模块
            if (str_contains($controller, '\\')) {
                [$module, $controller] = explode('\\', $controller);
            }
        }

        return [
            'module' => $module,
            'controller' => $controller,
            'action' => $action
        ];
    }

    /**
     * 记录操作日志
     */
    protected function recordOperateLog(string $module, string $controller, string $action, string $route, $response, $request): void
    {
        // 获取当前登录用户ID
        $user = $request->user ?? null;
        $userId = $user ? ($user['id'] ?? 0) : 0;

        if (empty($userId)) {
            return;
        }

        // 计算请求处理耗时（毫秒）
        $timeTaken = intval((microtime(true) - $this->requestStartAt) * 1000);

        // 获取请求参数
        $params = Request::param();
        // 如果参数过长则不记录
        if (!empty($params)) {
            if (strlen(json_encode($params, JSON_UNESCAPED_UNICODE)) > 5000) {
                $params = ['__log_notice__' => '参数数据过大，已省略'];
            }
        }

        // 构建事件数据
        $eventData = [
            'module'     => $module,
            'operate'    => $controller . '@' . $action,
            'route'      => $route,
            'params'     => $params,
            'ip'         => Request::ip(),
            'creatorId'  => $userId,
            'method'     => Request::method(),
            'description' => $this->getActionDescription($controller, $action),
            'success'    => $this->isResponseSuccess($response),
            'errorMessage' => $this->getResponseErrorMessage($response),
            'httpCode'   => $response->getCode(),
            'startAt'    => intval($this->requestStartAt),
            'timeTaken'  => $timeTaken,
        ];

        // 触发事件
        Event::trigger(new OperateLogEvent($eventData));
    }

    /**
     * 获取操作描述
     */
    protected function getActionDescription(string $controller, string $action): string
    {
        // 可以通过配置文件或注解等方式定义操作描述
        // 这里简单返回控制器和方法
        return "访问{$controller}控制器的{$action}方法";
    }

    /**
     * 判断响应是否成功
     */
    protected function isResponseSuccess($response): bool
    {
        // 根据项目实际情况判断响应是否成功
        if (method_exists($response, 'getData')) {
            $data = $response->getData();
            if (is_array($data) && isset($data['code'])) {
                return $data['code'] === CodeEnum::SUCCESS->value;
            }
        }

        return $response->getCode() === 200;
    }

    /**
     * 获取响应错误信息
     */
    protected function getResponseErrorMessage($response): string
    {
        if (method_exists($response, 'getData')) {
            $data = $response->getData();
            if (is_array($data) && isset($data['message'])) {
                return $data['message'];
            }
        }

        return '';
    }
}
