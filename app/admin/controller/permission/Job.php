<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\admin\entity\permission\Job as JobEntity;

/**
 * @property JobEntity $entity
 */
class Job extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new JobEntity();
    }
}
