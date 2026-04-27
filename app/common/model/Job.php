<?php

namespace app\common\model;

use app\common\support\AndyModel;

class Job extends AndyModel
{
    // protected function init(): void
    // {
    //     $this->setOptions([
    //         'creatorTypeColumn' => 'hello world',
    //         'perPage' => 40, //这里设置会覆盖父类配置，如果不设置就是 10
    //     ]);
    // }
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'job',
            'searchable' => [
                'job_name' => 'like',
                'coding' => 'like',
                'status' => '=',
                'creator_id' => '=',
            ],
        ];
    }

    /**
     * 岗位与用户的多对多关联
     * @return \think\model\relation\BelongsToMany
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'user_job', 'user_id', 'job_id');
    }
}
