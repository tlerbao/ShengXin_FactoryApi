<?php

namespace app\admin\middleware;

use app\admin\entity\permission\User as UserEntity;
use app\common\model\User as UserModel;
use app\common\exceptions\PermissionForbiddenException;
use app\Request;

class PermissionGateMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        /* @var UserModel $user */
        if (! $request->user->can()) {
            throw new PermissionForbiddenException();
        }

        return $next($request);
    }
}
