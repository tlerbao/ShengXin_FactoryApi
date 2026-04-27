<?php

namespace app\admin\controller;

use app\common\model\Job as JobModel;

class Index extends AdminController
{
    public function initialize(): void
    {
        $this->model = new JobModel();
    }

    public function index()
    {
        echo phpinfo();
    }
}
