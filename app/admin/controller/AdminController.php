<?php

namespace app\admin\controller;

use app\common\support\controller\Response;
use app\common\support\controller\Resource;
use app\common\support\controller\Auth;
use app\common\support\AndyModel;
use think\Model;
use think\Request;
use app\common\support\AndyEntity;
use think\Entity;

abstract class AdminController
{
    use Response, Resource, Auth;

    /**
     * 子类自动注入 model
     *
     * @var AndyModel|Model
     */
    protected AndyModel|Model $model;

    /**
     * 子类自动注入 entity
     *
     * @var AndyEntity|Entity
     */
    protected AndyEntity|Entity $entity;

    /**
     * 实际请求的 request 对象
     *
     * @var Request
     */
    protected Request $request;
    public function __construct(Request $request)
    {
        $this->request = $request;

        $this->initialize();
    }

    public function initialize() {}
}
