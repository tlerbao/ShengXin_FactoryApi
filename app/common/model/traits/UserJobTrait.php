<?php

namespace app\common\model\traits;

use app\common\model\Job;

/**
 * 用户-岗位关联 Trait
 * 
 * 提供用户与岗位多对多关联的方法集合
 */
trait UserJobTrait
{
    /**
     * 定义与岗位模型的多对多关联
     * 
     * @return \think\model\relation\BelongsToMany
     */
    public function jobs()
    {
        return $this->belongsToMany(Job::class, 'user_job', 'job_id', 'user_id');
    }

    /**
     * 获取用户所有岗位
     * 
     * @return \think\Collection 岗位集合
     */
    public function getJobs()
    {
        return $this->jobs()->select();
    }

    /**
     * 为用户分配岗位
     * 
     * @param array $jobs 岗位ID数组
     * @param array $extra 中间表额外数据
     * @return boolean 是否成功
     */
    public function attachJobs(array $jobs, array $extra = [])
    {
        if (empty($jobs)) {
            return true;
        }

        sort($jobs);

        return $this->jobs()->attach($jobs, $extra);
    }

    /**
     * 移除用户岗位
     * 
     * @param array $jobs 要移除的岗位ID数组，为空时移除所有岗位
     * @return integer 影响行数
     */
    public function detachJobs(array $jobs = []): int
    {
        if (empty($jobs)) {
            return $this->jobs()->detach();
        }

        return $this->jobs()->detach($jobs);
    }

    /**
     * 同步用户岗位关系（移除旧关联，建立新关联）
     * 
     * @param array $jobs 岗位ID数组
     * @param bool $detaching 是否移除不在数组中的关联，默认为true
     * @return array 返回变更情况 ['attached' => [...], 'detached' => [...]]
     */
    public function syncJobs(array $jobs, bool $detaching = true)
    {
        return $this->jobs()->sync($jobs, $detaching);
    }

    /**
     * 检查用户是否拥有指定岗位
     *
     * @param int|array $jobId 岗位ID或岗位ID数组
     * @param bool $requireAll 是否要求用户拥有所有指定岗位
     * @return bool
     */
    public function hasJob($jobId, bool $requireAll = false): bool
    {
        $userJobs = $this->getJobs()->column('id');

        if (is_array($jobId)) {
            if ($requireAll) {
                return empty(array_diff($jobId, $userJobs));
            }
            return !empty(array_intersect($jobId, $userJobs));
        }

        return in_array($jobId, $userJobs);
    }
}
