<?php

namespace andyAdmin\common\repository\options;

use andy\AndyResponse;
use think\Response;

class IntroduceCompany implements OptionInterface
{
    public function get(): Response
    {
        return AndyResponse::success(
            app(\andyAdmin\crm\model\IntroduceCompany::class)
                ->field(['company_name as label', 'id as value', 'type_id'])
                ->order('id desc')
                ->select()
        );
    }
}
