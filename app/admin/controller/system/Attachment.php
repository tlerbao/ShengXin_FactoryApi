<?php

namespace app\admin\controller\system;

use app\admin\controller\AdminController;
use app\admin\entity\system\Attachment as AttachmentEntity;

/**
 * protected AttachmentEntity $entity;
 * @package app\admin\controller\system
 */
class Attachment extends AdminController
{
    public function initialize()
    {
        parent::initialize();
        $this->entity = new AttachmentEntity();
    }
}
