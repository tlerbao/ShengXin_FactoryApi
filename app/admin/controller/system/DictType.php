<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\DictData;
use app\admin\entity\system\DictType as DictTypeEntity;

/**
 * @property DictTypeEntity $entity
 */
class DictType extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new DictTypeEntity();
    }

    public function delete($id)
    {
        if (DictData::where('type_id', $id)->count() > 0) {
            return $this->error('该字典类型下有数据，不能删除');
        }
        return $this->success($this->entity->deleteBy($id));
    }
}
