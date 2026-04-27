<?php

namespace app\admin\controller\factory;

use app\admin\controller\AdminController;
use app\admin\entity\factory\Dealer as DealerEntity;

/**
 * @property DealerEntity $entity
 */
class Dealer extends AdminController
{
    public function initialize(): void
    {
        parent::initialize();
        $this->entity = new DealerEntity();
    }

    public function index()
    {
        $user = $this->user();
        /** @var \app\common\model\User $user */
        if ($user->isNature()) {
            $this->entity->setBeforeGetList(function ($query) {
                return $query->where('is_nature', 1);
            });
        }
        return $this->success($this->entity->getList());
    }
}
