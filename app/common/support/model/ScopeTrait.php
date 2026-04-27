<?php

declare(strict_types=1);

namespace app\common\support\model;

use app\common\model\User;

trait ScopeTrait
{

    /**
     * @param $query
     * @return mixed
     */
    public function scopeCreator($query): mixed
    {
        if ($this->getOption('field') && in_array('creator_id', $this->getField())) {
            return $query->addSelectSub(function () {
                $user = app(User::class);
                return $user->whereColumn($this->getTable() . '.creator_id', $user->getTable() . '.id')->field('username')->limit(1);
            }, 'creator');
        }

        return $query;
    }
}
