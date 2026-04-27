<?php

declare(strict_types=1);

namespace app\common\support;

use think\db\Query;
use think\helper\Str;
use think\Paginator;
use app\common\support\AndyModel;

/**
 * AndyQuery类
 * 
 * @property AndyModel $model 当前查询的模型对象
 */
class AndyQuery extends Query
{
    /**
     * @param $model
     * @param string $joinField
     * @param string $currentJoinField
     * @param array $field
     * @param string $type
     * @param array $bind
     * @return $this
     */
    public function andyJoin($model, string $joinField, string $currentJoinField, array $field = [], string $type = 'INNER', array $bind = []): static
    {
        $tableAlias = null;

        if (is_string($model)) {
            $table = app($model)->getTable();
        } else {
            list($model, $tableAlias) = $model;
            $table = app($model)->getTable();
        }

        // 合并字段
        $this->options['field'] = array_merge($this->options['field'] ?? [], array_map(function ($value) use ($table, $tableAlias) {
            return ($tableAlias ?: $table) . '.' . $value;
        }, $field));

        return $this->join(
            $tableAlias ? sprintf('%s %s', $table, $tableAlias) : $table,
            sprintf('%s.%s=%s.%s', $tableAlias ? $tableAlias : $table, $joinField, $this->getAlias(), $currentJoinField),
            $type,
            $bind
        );
    }

    /**
     * @param $model
     * @param string $joinField
     * @param string $currentJoinField
     * @param array $field
     * @param array $bind
     * @return $this
     */
    public function andyLeftJoin($model, string $joinField, string $currentJoinField, array $field = [], array $bind = []): static
    {
        return $this->andyJoin($model, $joinField, $currentJoinField, $field, 'LEFT', $bind);
    }

    /**
     * @param $model
     * @param string $joinField
     * @param string $currentJoinField
     * @param array $field
     * @param array $bind
     * @return $this
     */
    public function andyRightJoin($model, string $joinField, string $currentJoinField, array $field = [], array $bind = []): static
    {
        return $this->andyJoin($model, $joinField, $currentJoinField, $field, 'RIGHT', $bind);
    }

    /**
     * @param $field
     * @param bool $needAlias
     * @return $this|andyQuery
     */
    public function withoutField($field, bool $needAlias = false): andyQuery|static
    {
        if (empty($field)) {
            return $this;
        }

        if (is_string($field)) {
            $field = array_map('trim', explode(',', $field));
        }

        // * 改进逻辑：如果已经设置了特定字段，则只从已设置的字段中排除，而不是从所有表字段中排除
        if (isset($this->options['field']) && !empty($this->options['field']) && $this->options['field'] !== ['*']) {
            // 如果已经设置了具体字段，从已设置的字段中排除指定字段
            $currentFields = (array)$this->options['field'];
            $this->options['field'] = array_values(array_diff($currentFields, $field));
        } else {
            // 如果没有设置具体字段或设置为['*']，则从所有表字段中排除
            $tableFields = $this->getTableFields();
            $resultFields = $tableFields ? array_diff($tableFields, $field) : [];
            $this->options['field'] = array_values($resultFields);
        }

        // ! 确保字段数组是唯一的
        $this->options['field'] = array_unique($this->options['field']);

        if ($needAlias) {
            $alias = $this->getAlias();
            $this->options['field'] = array_map(function ($fieldName) use ($alias) {
                return $alias . '.' . $fieldName;
            }, $this->options['field']);
        }

        return $this;
    }

    /**
     * @param array $params
     * @return $this
     */
    public function andySearch(array $params = []): static
    {
        $params = empty($params) ? \request()->param() : $params;

        if (empty($params)) {
            return $this;
        }

        foreach ($params as $field => $value) {
            $method = 'search' . Str::studly($field) . 'Attr';
            // value in [null, '']
            if ($value !== null && $value !== '' && method_exists($this->model, $method)) {
                $this->model->$method($this, $value, $params);
            }
        }

        return $this;
    }

    /**
     * @param string $field
     * @return andyQuery
     */
    public function orderByDesc(string $field): static
    {
        return $this->order($field, 'desc');
    }

    /**
     * @param array $params
     * @return Query
     */
    public function quickSearch(array $params = []): Query
    {
        $params = array_merge(request()->all(), $params);

        if (! $this->model->getOption('searchable')) {
            return $this;
        }

        // filter null & empty string
        $params = array_filter($params, function ($value) {
            return (is_string($value) && strlen($value)) || is_numeric($value);
        });

        $wheres = [];

        if (! empty($this->model->getOption('searchable'))) {
            foreach ($this->model->getOption('searchable') as $field => $op) {
                // 临时变量
                $_field = $field;
                // contains alias
                if (str_contains($field, '.')) {
                    [, $_field] = explode('.', $field);
                }

                if (isset($params[$_field]) && $searchValue = $params[$_field]) {
                    $operate = strtolower($op);
                    $value = $searchValue;
                    if ($operate == 'op') {
                        $value = implode(',', $searchValue);
                    }

                    if ($operate == 'like') {
                        $value = "%{$searchValue}%";
                    }

                    if ($operate == 'rlike') {
                        $op = 'like';
                        $value = $searchValue . '%';
                    }

                    if ($operate == 'llike') {
                        $op = 'like';
                        $value = '%' . $searchValue;
                    }

                    if (str_ends_with('_at', $_field) || str_ends_with('_time', $_field)) {
                        $value = is_string($searchValue) ? strtotime($searchValue) : $searchValue;
                    }

                    $wheres[] = [$field, strtolower($op), $value];
                }
            }
        }

        // 组装 where 条件
        foreach ($wheres as $w) {
            [$field, $op, $value] = $w;
            if ($op == 'in') {
                // in 操作的值必须是数组，所以 value 必须更改成 array
                $this->whereIn($field, is_array($value) ? $value : explode(',', $value));
            } else {
                $this->where($field, $op, $value);
            }
        }

        return $this;
    }

    /**
     * 获取数据表别名
     *
     * @param string $table 数据表（留空取当前表）
     * @return string
     */
    public function getAlias(string $table = ''): string
    {
        if ('' === $table) {
            $table = $this->getTable();
        }

        return isset($this->options['alias'][$table]) ? $this->options['alias'][$table] : $table;
    }

    /**
     * @param string $field
     * @param $condition
     * @param string $logic
     * @param string $option
     * @return Query
     */
    public function whereLike(string $field, $condition, string $logic = 'AND', string $option = 'both'): Query
    {
        switch ($option) {
            case 'both':
                $condition = '%' . $condition . '%';
                break;
            case 'left':
                $condition = '%' . $condition;
                break;
            default:
                $condition .= '%';
        }

        if (strpos($field, '.') === false) {
            $field = $this->getAlias() . '.' . $field;
        }

        return parent::whereLike($field, $condition, $logic);
    }

    /**
     * @param string $field
     * @param $condition
     * @param string $logic
     * @return $this
     */
    public function whereLeftLike(string $field, $condition, string $logic = 'AND'): Query
    {
        return $this->where($field, $condition, $logic, 'left');
    }

    /**
     * @param string $field
     * @param $condition
     * @param string $logic
     * @return $this
     */
    public function whereRightLike(string $field, $condition, string $logic = 'AND'): Query
    {
        return $this->where($field, $condition, $logic, 'right');
    }

    /**
     * @param $fields
     * @return $this
     */
    public function addFields($fields): static
    {
        if (is_string($fields)) {
            $this->options['field'][] = $fields;

            return $this;
        }

        $this->options['field'] = array_merge($this->options['field'], $fields);

        return $this;
    }

    public function paginate($listRows = null, $simple = false): Paginator
    {
        if (!$listRows) {
            $limit = \request()->param('limit');

            $listRows = $limit ?: AndyModel::getOption('perPage');
        }

        return parent::paginate($listRows, $simple); // TODO: Change the autogenerated stub
    }


    /**
     * @param string $order
     * @return $this
     */
    public function andyOrder(string $order = 'desc'): static
    {
        if (in_array('sort', array_keys($this->getFields()))) {
            $this->order($this->getTable() . '.sort', $order);
        }

        if (in_array('weight', array_keys($this->getFields()))) {
            $this->order($this->getTable() . '.weight', $order);
        }

        $this->order($this->getTable() . '.' . $this->getPk(), $order);

        return $this;
    }

    /**
     * @param callable $callable
     * @param string $as
     * @return $this
     */
    public function addSelectSub(callable $callable, string $as): static
    {
        $this->field(sprintf('%s as %s', $callable()->buildSql(), $as));

        return $this;
    }

    /**
     * @param $field
     * @param int $amount
     * @return int
     * @throws \think\db\exception\DbException
     */
    public function increment($field, int $amount = 1): int
    {
        return $this->inc($field, $amount)->update();
    }

    /**
     * @param $field
     * @param int $amount
     * @return int
     * @throws \think\db\exception\DbException
     */
    public function decrement($field, int $amount = 1): int
    {
        return $this->dec($field, $amount)->update();
    }
}
