<?php

namespace app\common\support\controller;

trait Auth
{
    /**
     * 获取当前用户
     * 
     * @return mixed 返回当前用户模型实例
     */
    protected function user(): mixed
    {
        return $this->request->user;
    }

    /**
     * @return mixed
     */
    protected function uid(): mixed
    {
        return $this->user()['id'] ?? null;
    }
}
