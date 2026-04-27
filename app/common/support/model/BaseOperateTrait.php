<?php

declare(strict_types=1);

namespace app\common\support\model;

use app\common\exceptions\FailedException;
use app\common\exceptions\PermissionForbiddenException;
use app\common\enums\StatusEnum;
use app\common\support\relation\RelationHandler;
use Closure;
use think\db\exception\DataNotFoundException;
use think\db\exception\DbException;
use think\db\exception\ModelNotFoundException;
use think\facade\Request;
use think\Model;
use think\Entity;

/**
 * base operate
 */
trait BaseOperateTrait
{
    /**
     * @param array $fields
     * @return mixed
     */
    public function getList(array $fields = ['*']): mixed
    {
        // 数据权限 - 提前调用，在 $this 还是 AndyModel 时
        $builder = ($this->getOption('dataRange') ? $this->dataRange() : $this)
            ->field($fields)
            ->creator()
            ->quickSearch();

        // before list
        if ($this->getOption('beforeGetList') && $this->getOption('beforeGetList') instanceof Closure) {
            $builder = call_user_func($this->getOption('beforeGetList'), $builder);
        }

        // 排序
        if ($this->getOption('sortField') && in_array($this->getOption('sortField'), $this->getField())) {
            $builder = $builder->order($this->aliasField($this->getOption('sortField')), $this->getOption('sortDesc') ? 'desc' : 'asc');
        }

        // 动态排序
        $dynamicSortField = Request::get('sortField');
        if ($dynamicSortField && $dynamicSortField <> $this->getOption('sortField')) {
            $builder = $builder->order($this->aliasField($dynamicSortField), Request::get('sortOrder', 'asc'));
        }
        $builder = $builder->order($this->aliasField($this->getPk()), $this->getOption('sortDesc') ? 'desc' : 'asc');

        // 分页
        if ($this->getOption('isPaginate')) {
            return $builder->paginate(Request::get('limit', $this->getOption('perPage'), 'int'));
        }

        $data = $builder->select();
        // if set as tree, it will show tree data
        if ($this->getOption('asTree')) {
            return $data->toTree();
        }

        return $data;
    }


    /**
     * 保存数据到当前模型实例
     * 适合单条数据保存，如果在循环中使用会覆盖前面的操作结果
     *
     * @param array $data
     * @return mixed
     */
    public function storeBy(array $data): mixed
    {
        // 保留原始 fields，防止里面的原始 field 被 filter 去除
        $originFields  = array_keys($data);

        $saveData = $this->filterData($data);

        if ($this->save($saveData)) {
            // 处理关联数据
            $this->processRelations($this, $data, $originFields, 'create');

            return $this->getKey();
        }

        return false;
    }

    /**
     * 创建新的模型实例并保存数据
     * 适合循环调用进行批量创建，每次创建独立的新记录
     *
     * @param array $data
     * @return false|mixed
     */
    public function createBy(array $data): mixed
    {
        // 保留原始 fields，防止里面的原始 field 被 filter 去除
        $originFields  = array_keys($data);

        $model = $this->newInstance();

        $saveData = $this->filterData($data);
        if ($model->save($saveData)) {
            // 处理关联数据
            $this->processRelations($model, $data, $originFields, 'create');
            return $model->getKey();
        }

        return false;
    }

    /**
     * update
     *
     * @param $id
     * @param array $data
     * @return mixed
     */
    public function updateBy($id, array $data): mixed
    {
        // 保留原始 fields，防止里面的原始 field 被 filter 去除
        $originFields  = array_keys($data);

        $model = $this->where($this->getPk(), $id)->find();

        $saveData = $this->filterData($data);

        if ($model->save($saveData)) {
            // 处理关联数据
            $this->processRelations($model, $data, $originFields, 'update');
        }

        return true;
    }

    /**
     * filter data/ remove null && empty string
     *
     * @param array $data
     * @return array
     */
    protected function filterData(array $data): array
    {
        // 表单保存的数据集合
        $fillable = $this->getField();

        foreach ($data as $k => $val) {
            if ($this->getOption('autoNull2EmptyString') && is_null($val)) {
                $data[$k] = '';
            }

            if (!empty($fillable) && !in_array($k, $fillable)) {
                unset($data[$k]);
            }

            if (in_array($k, [$this->getUpdatedAtColumn(), $this->getCreatedAtColumn()])) {
                unset($data[$k]);
            }
        }
        // 如果启用了填充创建者ID，且（未设置field过滤 或 creator_id在允许字段中）
        if ($this->getOption('isFillCreatorId') && in_array($this->getCreatorIdColumn(), $fillable)) {
            $data[$this->getCreatorIdColumn()] = request()->user->id;
        }

        return $data;
    }


    /**
     * get first by ID
     *
     * @param $value
     * @param null $field
     * @param string[] $columns
     * @return ?Model|Entity
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function firstBy($value, $field = null, array $columns = ['*']): Model|Entity
    {
        $field = $field ?: $this->getPk();

        /* @var CatchModel|Model $model */
        $model = $this->where($field, $value)->field($columns)->find();

        if (!$model) {
            throw new FailedException('数据不存在');
        }

        // 处理 autoWriteRelations，将关联数据加载到模型属性中
        if (!empty($this->getOption('autoWriteRelations'))) {
            foreach ($this->getOption('autoWriteRelations') as $relation) {
                //Todo 为完成，读取单条是否自动关联
            }
        }

        if ($this->getOption('afterFirstBy') && $this->getOption('afterFirstBy') instanceof Closure) {
            $model = call_user_func($this->getOption('afterFirstBy'), $model);
        }

        return $model;
    }

    /**
     * delete model
     *
     * @param $id
     * @param bool $force
     * @return bool|null
     * @throws DataNotFoundException
     * @throws DbException
     * @throws ModelNotFoundException
     */
    public function deleteBy($id, bool $force = false): ?bool
    {
        /* @var Model $model */
        $model = $this->where($this->getPk(), $id)->find();

        // 权限验证：检查是否可以删除他人数据
        $this->checkDeletePermission($model);

        if (
            in_array($this->getParentIdColumn(), $this->getField())
            && $this->where($this->getParentIdColumn(), $model->id)->find()
        ) {
            throw new FailedException('请先删除子级');
        }

        if ($force) {
            $deleted = $model->force()->delete();
        } else {
            $deleted = $model->delete();
        }

        // if ($deleted) {
        //     // 处理关联数据删除
        //     $this->processRelations($model, [], [], 'delete');
        // }

        return $deleted;
    }

    /**
     * 批量删除
     *
     * @param array|string $ids
     * @param bool $force
     * @param Closure|null $callback
     * @return true
     */
    public function deletesBy(array|string $ids, bool $force = false, Closure $callback = null): bool
    {
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        $this->transaction(function () use ($ids, $force, $callback) {
            foreach ($ids as $id) {
                $this->deleteBy($id, $force);
            }

            if ($callback) {
                $callback($ids);
            }
        });

        return true;
    }

    /**
     * disable or enable
     *
     * @param $id
     * @param string $field
     * @return bool
     */
    public function toggleBy($id, string $field = 'status'): bool
    {
        $model = $this->firstBy($id);

        $status = $model->getData($field) == StatusEnum::ENABLE ? StatusEnum::DISABLE->value : StatusEnum::ENABLE->value;

        $model->data([$field => $status]);

        if ($model->save() && in_array($this->getParentIdColumn(), $this->getField())) {
            $this->updateChildren($id, $field, $model->getData($field));
        }

        return true;
    }

    /**
     *
     * @param array|string $ids
     * @param string $field
     * @return true
     */
    public function togglesBy(array|string $ids, string $field = 'status'): bool
    {
        if (is_string($ids)) {
            $ids = explode(',', $ids);
        }

        $this->transaction(function () use ($ids, $field) {
            foreach ($ids as $id) {
                $this->toggleBy($id, $field);
            }
        });

        return true;
    }


    /**
     * 递归处理
     *
     * @param int|array $parentId
     * @param string $field
     * @param int $value
     */
    public function updateChildren(mixed $parentId, string $field, mixed $value): void
    {
        if (!$parentId) {
            $parentId = [$parentId];
        }

        $childrenId = $this->whereIn($this->getParentIdColumn(), $parentId)->column('id');

        if (count($childrenId)) {
            if ($this->whereIn($this->getParentIdColumn(), $parentId)->update([
                $field => $value,
            ])) {
                $this->updateChildren($childrenId, $field, $value);
            }
        }
    }

    /**
     * 批量更新排序
     *
     * @time 2023年12月01日
     * @param array $ids 排序后的ID数组
     * @param string $sortField 排序字段名称，默认为sort
     * @param int $step 排序步长，默认为10
     * @param bool $isDesc 是否为降序排列，默认为false
     * @return bool
     */
    public function batchSort(array $ids, string $sortField = 'sort', int $step = 10, bool $isDesc = false): bool
    {
        if (empty($ids)) {
            return false;
        }

        // 开始事务
        $this->startTrans();
        try {
            $total = count($ids);

            // 为每个ID分配新的排序值
            foreach ($ids as $index => $id) {
                // 根据排序方向计算排序值
                if ($isDesc) {
                    // 降序：最前面的索引获得最大的排序值
                    $newSort = ($total - $index) * $step;
                } else {
                    // 升序：最前面的索引获得最小的排序值
                    $newSort = ($index + 1) * $step;
                }

                static::update([$sortField => $newSort], [$this->getPk() => $id]);
            }

            $this->commit();
            return true;
        } catch (\Exception $e) {
            $this->rollback();
            return false;
        }
    }

    /**
     * alias field
     *
     * @param string|array $fields
     * @return string|array
     */
    public function aliasField(string|array $fields): string|array
    {
        $table = $this->getTable();

        if (is_string($fields)) {
            return sprintf('%s.%s', $table, $fields);
        }

        foreach ($fields as &$field) {
            $field = sprintf('%s.%s', $table, $field);
        }

        return $fields;
    }


    /**
     * get updated at column
     *
     * @return string|null
     */
    public function getUpdatedAtColumn(): ?string
    {
        $updatedAtColumn = $this->getOption('updateTime');

        if (!in_array($updatedAtColumn, $this->getField())) {
            $updatedAtColumn = null;
        }

        return $updatedAtColumn;
    }

    /**
     * get created at column
     *
     * @return string|null
     */
    public function getCreatedAtColumn(): ?string
    {
        $createdAtColumn = $this->getOption('createTime');

        if (!in_array($createdAtColumn, $this->getField())) {
            $createdAtColumn = null;
        }

        return $createdAtColumn;
    }

    /**
     *
     * @return string
     */
    public function getCreatorIdColumn(): string
    {
        return 'creator_id';
    }

    /**
     *
     * @return $this
     */
    protected function setCreatorId(): static
    {
        $this->data([$this->getCreatorIdColumn() => request()->user->id]);

        return $this;
    }

    /**
     *
     * @param string $parentId
     * @return $this
     */
    public function setParentIdColumn(string $parentId): static
    {
        $this->setOption('parentIdColumn', $parentId);

        return $this;
    }

    /**
     *
     * @param string $sortField
     * @return $this
     */
    protected function setSortField(string $sortField): static
    {
        $this->setOption('sortField', $sortField);

        return $this;
    }

    /**
     *
     * @return $this
     */
    protected function setPaginate(bool $isPaginate = true): static
    {
        $this->setOption('isPaginate', $isPaginate);

        return $this;
    }


    /**
     * @return array
     */
    public function getField(): array
    {
        return $this->getOption('field') ? $this->getOption('field') : [];
        // return property_exists($this, 'field') ? $this->field : $this->getOption('field');
    }

    /**
     * get parent id
     *
     * @return string
     */
    public function getParentIdColumn(): string
    {
        return $this->getOption('parentIdColumn');
    }

    /**
     * set data range
     *
     * @param bool $use
     * @return $this
     */
    public function setDataRange(bool $use = true): static
    {
        $this->setOption('dataRange', $use);

        return $this;
    }

    /**
     * @param bool $auto
     * @return $this
     */
    public function setAutoNull2EmptyString(bool $auto = true): static
    {
        $this->setOption('autoNull2EmptyString', $auto);

        return $this;
    }

    /**
     * @param bool $is
     * @return $this
     */
    public function fillCreatorId(bool $is = true): static
    {
        $this->setOption('isFillCreatorId', $is);

        return $this;
    }

    /**
     * 获取创建者类型字段名
     *
     * @return string
     */
    public function getCreatorTypeColumn(): string
    {
        return 'creator_type';
    }

    /**
     * 处理关联数据
     *
     * @param Model|Entity $model
     * @param array $data
     * @param array $originFields
     * @param string $operation create|update|delete
     * @return void
     */
    protected function processRelations($model, array $data, array $originFields, string $operation): void
    {
        if (empty($this->getOption('autoWriteRelations'))) {
            return;
        }

        $handler = new RelationHandler();

        foreach ($this->getOption('autoWriteRelations') as $relation) {
            // 对于删除操作，不需要检查字段和数据
            if ($operation === 'delete') {
                $handler->handle($model, $relation, [], $operation);
                continue;
            }

            // 对于创建和更新操作，检查字段和数据
            if (in_array($relation, $originFields)) {
                $relationData = $data[$relation] ?? [];

                // 创建操作时，只有非空数据才处理
                if ($operation === 'create' && empty($relationData)) {
                    continue;
                }

                $handler->handle($model, $relation, $relationData, $operation);
            }
        }
    }

    /**
     * 检查删除权限
     * 超级管理员可以删除任何数据，普通用户只能删除自己创建的数据
     *
     * @param Model|Entity $model
     * @return void
     * @throws PermissionForbiddenException
     */
    protected function checkDeletePermission($model): void
    {
        // 获取当前用户
        $currentUser = request()->user ?? null;

        if (!$currentUser) {
            throw new PermissionForbiddenException('用户未登录');
        }

        // 超级管理员可以删除任何数据
        if ($currentUser->isSuperAdmin()) {
            return;
        }

        // 检查模型是否有 creator_id 字段
        if (!in_array($this->getCreatorIdColumn(), $this->getField())) {
            // 如果没有 creator_id 字段，则允许删除（向后兼容）
            return;
        }

        // 检查是否是数据的创建者
        $creatorId = $model->getData($this->getCreatorIdColumn());
        if ($creatorId != $currentUser->id) {
            throw new PermissionForbiddenException('无权删除他人创建的数据');
        }
    }
}
