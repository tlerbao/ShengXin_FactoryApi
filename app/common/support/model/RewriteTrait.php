<?php

namespace app\common\support\model;

use app\common\support\AndyModelCollection;

/**
 * 重写 think\Model 的方法
 *
 * Trait RewriteTrait
 * @package catcher\traits\db
 */
trait RewriteTrait
{
    /**
     * 在trait中定义hidden属性的默认值
     * 
     * @var array
     */
    protected array $hidden = [];

    /**
     * @return array
     */
    protected function defaultHiddenFields(): array
    {
        return [$this->getOption('deleteTime')];
    }

    /**
     * @param array $hidden
     * @param bool $merge
     * @return $this
     */
    public function hidden(array $hidden = [], bool $merge = false): static
    {
        /**
         * 合并属性
         */
        if (!count($this->getOption('hidden'))) {
            $this->setOption('hidden', array_merge($this->getOption('hidden'), $hidden));

            return $this;
        }

        $this->setOption('hidden', $hidden);

        return $this;
    }

    /**
     * @param iterable $collection
     * @param string|null $resultSetType
     * @return \think\model\Collection
     */
    public function toCollection(iterable $collection = [], string $resultSetType = null): \think\model\Collection
    {
        $resultSetType = $resultSetType ?: $this->getOption('resultSetType');

        if ($resultSetType && str_contains($resultSetType, '\\')) {
            $collection = new $resultSetType($collection);
        } else {
            $collection = new AndyModelCollection($collection);
        }

        return $collection;
    }
}
