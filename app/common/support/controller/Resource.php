<?php

namespace app\common\support\controller;

trait Resource
{

    protected function getHandler()
    {
        return property_exists($this, 'entity') ? $this->entity : $this->model;
    }

    public function index()
    {
        return $this->success($this->getHandler()->getList());
    }


    public function save()
    {
        return $this->success($this->getHandler()->storeBy($this->request->all()));
    }


    public function read($id)
    {
        return $this->success($this->getHandler()->firstBy($id));
    }

    public function update($id)
    {
        return $this->success($this->getHandler()->updateBy($id, $this->request->all()));
    }


    public function delete($id)
    {
        return $this->success($this->getHandler()->deleteBy($id));
    }

    public function deletes()
    {
        return $this->success($this->getHandler()->deletesBy($this->request->param('ids')));
    }

    public function enable($id)
    {
        return $this->success($this->getHandler()->toggleBy($id));
    }
}
