<?php

namespace app\common\support;

use app\common\exceptions\FailedException;
use think\exception\RouteNotFoundException;
use think\Request;
use Throwable;

class AndyException
{
    public static function render(Request $request, Throwable $e): Throwable|FailedException
    {
        $message = $e->getMessage();

        if ($e instanceof RouteNotFoundException) {
            $message = $request->url() . ' 路由没有找到，请通过 [php think route:list] 查看路由是否存在或者对应的请求方法是否正确';
            return new FailedException($message, $e->getCode());
        }

        return $e;
    }
}
