<?php

namespace app\common\support;

use app\common\support\model\ScopeTrait;
use app\common\support\model\BaseOperateTrait;
use app\common\support\model\WithAttributes;
use app\common\support\model\WithEvents;
use app\common\support\model\RewriteTrait;
use think\Model;
use think\model\concern\SoftDelete;

class AndyModel extends Model
{
    use SoftDelete, ScopeTrait, BaseOperateTrait, WithEvents, RewriteTrait;

    protected function getOptions(): array
    {
        return [
            'autoWriteTimestamp' => true,
            'createTime' => 'created_at',
            'updateTime' => 'updated_at',
            'deleteTime' => 'deleted_at',
            'dateFormat' => 'Y-m-d',
            'isSoftDelete' => true,
            'defaultSoftDelete' => 0,

            'perPage' => 10,
            'isPaginate' => true,
            'parentIdColumn' => 'parent_id',
            'sortField' => '',
            'sortDesc' => true,
            'asTree' => false,
            'dataRange' => false,
            'searchable' => [],
            'autoWriteRelations' => [],
            'autoNull2EmptyString' => true,
            'isFillCreatorId' => true,
            'creatorTypeColumn' => 'creator_type',
            'creatorIdColumn' => 'creator_id',
            'beforeGetList' => null,
            'afterFirstBy' => null,
        ];
    }

    const DISABLED = 2;
    const ENABLE = 1;

    public function __construct(array|object $data = [])
    {
        parent::__construct($data);

        // 隐藏字段
        $this->setOption('hidden', array_merge($this->getOption('hidden'), $this->defaultHiddenFields()));

        // 数据权限自动
        $this->autoDataRange();
    }


    /**
     * 子类实现自定义
     *
     * @return void
     */
    // protected function initialize() {}

    /**
     * @return array
     */
    public function getSchema(): array
    {
        return $this->schema;
    }

    /**
     * @return void
     */
    protected function autoDataRange(): void
    {
        // auto use data range
        foreach (class_uses_recursive(static::class) as $trait) {
            if (str_contains($trait, 'DataRangScopeTrait')) {
                $this->setDataRange();
            }
        }
    }

    /**
     * 重写通过属性控制，支持软删除
     *
     * @param bool $read
     * @return bool|string
     */
    public function getDeleteTimeField(bool $read = false): bool|string
    {
        if (!$this->getOption('isSoftDelete')) {
            return false;
        }

        $field = $this->getOption('deleteTime') ?: 'delete_time';

        if (false === $field) {
            return false;
        }

        if (!str_contains($field, '.')) {
            $field = '__TABLE__.' . $field;
        }

        if (!$read && str_contains($field, '.')) {
            $array = explode('.', $field);
            $field = array_pop($array);
        }

        return $field;
    }
}
