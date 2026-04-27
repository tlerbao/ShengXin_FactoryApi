<?php
namespace andyAdmin\common\repository\options;

use andy\AndyAdmin;
use andy\AndyResponse;
use think\Response;
use andyAdmin\crm\model\ProductCategory;

class ChangeLogType implements OptionInterface
{
    public function get(): Response
    {
        return AndyResponse::success([
            ['label' => 'API', 'value' => 'API'],
            ['label' => 'PC', 'value' => 'PC'],
            ['label' => 'Mobile', 'value' => 'Mobile'],
        ]);
    }
}
