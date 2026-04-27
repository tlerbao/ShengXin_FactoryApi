<?php

namespace app\admin\controller\permission;

use app\admin\controller\AdminController;
use app\common\enums\CodeEnum;
use app\admin\entity\permission\Brand as BrandEntity;

/**
 * @property BrandEntity $entity
 */
class Brand extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new BrandEntity();
    }
}
