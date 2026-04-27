<?php

namespace app\common\model;

use app\common\support\AndyModel;
use think\model\relation\HasMany;

class Permission extends AndyModel
{
    protected function getOptions(): array
    {
        return [
            ...parent::getOptions(),
            'name' => 'permission',
            'isPaginate' => false,
            'asTree' => false,
            'sortField' => 'sort',
            'sortDesc' => false,
            'field' => [
                'id',
                'title',
                'meta',
                'type',
                'parent_id',
                'level',
                'path',
                'active_path',
                'module',
                'auth_code',
                'component',
                'status',
                'link_src',
                'sort',
                'creator_id',
                'created_at',
                'updated_at',
                'deleted_at'
            ]
        ];
    }

    const CATALOG = 'catalog';
    const MENU = 'menu';
    const ACTION = 'action';
    const EMBEDDED = 'embedded';
    const LINK = 'link';

    /**
     * 判断是否为目录类型
     * @return bool
     */
    public function isCatalog()
    {
        return $this->type === self::CATALOG;
    }

    /**
     * 判断是否为菜单类型
     * @return bool
     */
    public function isMenu()
    {
        return $this->type === self::MENU;
    }

    /**
     * 判断是否为按钮类型
     * @return bool
     */
    public function isAction()
    {
        return $this->type === self::ACTION;
    }

    /**
     * 判断是否为内嵌页类型
     * @return bool
     */
    public function isEmbedded()
    {
        return $this->type === self::EMBEDDED;
    }

    /**
     * 判断是否为外链类型
     * @return bool
     */
    public function isLink()
    {
        return $this->type === self::LINK;
    }



    /**
     * 权限与角色的多对多关联
     * @return \think\model\relation\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(Role::class, 'role_permission', 'role_id', 'permission_id');
    }

    /**
     * 获取权限下的按钮
     * @return HasMany
     */
    public function actions()
    {
        return $this->hasMany(self::class, 'parent_id', 'id')->where('type', 'action');
    }
}
