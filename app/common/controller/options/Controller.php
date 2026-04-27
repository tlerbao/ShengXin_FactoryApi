<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;
use ReflectionClass;
use ReflectionMethod;

class Controller implements OptionInterface
{
    /**
     * 获取控制器方法列表
     *
     * @return array
     */
    public function get(): array
    {
        $module = request()->get('module');
        if (empty($module)) {
            return [];
        }

        $controllerPath = $this->getControllerPath($module);
        if (!is_dir($controllerPath)) {
            return [];
        }

        return $this->scanControllersWithMethods($controllerPath, $module);
    }

    /**
     * 获取控制器路径
     *
     * @param string $module
     * @return string
     */
    private function getControllerPath(string $module): string
    {
        $subPath = $module === 'default' ? '' : $module;
        return app_path('admin/controller/' . $subPath);
    }

    /**
     * 扫描控制器文件及其方法
     *
     * @param string $path
     * @param string $module
     * @return array
     */
    private function scanControllersWithMethods(string $path, string $module): array
    {
        $results = [];
        $excludedControllers = $this->notContains();
        $excludedMethods = $this->getExcludedMethods();

        $files = scandir($path);
        foreach ($files as $file) {
            if ($this->isValidControllerFile($path, $file)) {
                $controllerName = pathinfo($file, PATHINFO_FILENAME);

                if (!in_array($controllerName, $excludedControllers, true)) {
                    $methods = $this->getControllerMethods($controllerName, $module);
                    
                    // 过滤排除的方法
                    $availableMethods = array_filter($methods, function($method) use ($excludedMethods) {
                        return !in_array($method, $excludedMethods, true);
                    });
                    
                    if (empty($availableMethods)) {
                        // 如果控制器没有可用的方法，显示控制器本身（便于调试和了解）
                        $results[] = [
                            'label' => "{$controllerName} (无可用方法)",
                            'value' => "{$controllerName}",
                        ];
                    } else {
                        // 添加所有可用的方法
                        foreach ($availableMethods as $method) {
                            $results[] = [
                                'label' => "{$controllerName}@{$method}",
                                'value' => "{$controllerName}@{$method}",
                            ];
                        }
                    }
                }
            }
        }

        return $results;
    }

    /**
     * 获取控制器的所有public方法
     *
     * @param string $controllerName
     * @param string $module
     * @return array
     */
    private function getControllerMethods(string $controllerName, string $module): array
    {
        try {
            // 构建完整的类名
            $subNamespace = $module === 'default' ? '' : '\\' . $module;
            $className = "app\\admin\\controller{$subNamespace}\\{$controllerName}";

            // 检查类是否存在
            if (!class_exists($className)) {
                return [];
            }

            $reflection = new ReflectionClass($className);
            $methods = [];

            // 获取所有public方法，包括继承和trait的方法
            foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
                // 排除来自基础 Controller 类和 PHP 内置类的方法
                $declaringClassName = $method->getDeclaringClass()->getName();
                
                // 只排除明确不需要的基础类方法，保留 trait 和业务控制器的方法
                if (!$this->shouldExcludeMethodByClass($declaringClassName)) {
                    $methods[] = $method->getName();
                }
            }

            return array_unique($methods); // 去重
        } catch (\Exception $e) {
            // 记录错误日志（可选）
            // logger()->error("反射控制器失败: {$controllerName}", ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * 判断是否应该根据声明类排除方法
     *
     * @param string $declaringClassName
     * @return bool
     */
    private function shouldExcludeMethodByClass(string $declaringClassName): bool
    {
        $excludedClasses = [
            'think\\Controller',
            'think\\controller\\Rest',
            'app\\common\\controller\\AdminController', // 如果不想要基础控制器的方法
        ];

        foreach ($excludedClasses as $excludedClass) {
            if ($declaringClassName === $excludedClass || is_subclass_of($declaringClassName, $excludedClass)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 检查是否为有效的控制器文件
     *
     * @param string $path
     * @param string $file
     * @return bool
     */
    private function isValidControllerFile(string $path, string $file): bool
    {
        return $file !== '.' &&
            $file !== '..' &&
            !is_dir($path . DIRECTORY_SEPARATOR . $file) &&
            pathinfo($file, PATHINFO_EXTENSION) === 'php';
    }

    /**
     * 获取不包含的控制器列表
     *
     * @return array
     */
    protected function notContains(): array
    {
        return ['Auth', 'AdminController', 'Generate'];
    }

    /**
     * 获取需要排除的方法列表
     *
     * @return array
     */
    protected function getExcludedMethods(): array
    {
        return [
            // PHP 魔术方法
            '__construct',
            '__destruct',
            '__call',
            '__callStatic',
            '__get',
            '__set',
            '__isset',
            '__unset',
            '__toString',
            '__clone',
            
            // ThinkPHP 框架方法
            'initialize',
            '_empty',
            
            // 响应辅助方法
            'success',
            'error',
            'paginate',
            'json',
            'redirect',
            'display',
            'fetch',
            'assign',
            
            // 其他常见辅助方法
            'validate',
            'request',
            'response',
        ];
    }
}
