<?php

namespace app\common\support\controller;

use app\common\enums\CodeEnum;
use think\Paginator;
use think\response\Json;

/**
 * 响应 Trait
 */
trait Response
{
    public function success(mixed $data = [], string $message = '操作成功', int $code = CodeEnum::SUCCESS->value): Json
    {
        if ($data instanceof Paginator) {
            return $this->paginate($data);
        }

        return json([
            'code' => $code,
            'message' => $message,
            'data' => $data
        ]);
    }

    public function error(string $message = '', int $code = CodeEnum::FAILED->value): Json
    {
        return json([
            'code' => $code,
            'message' => $message,
        ]);
    }

    public function paginate(Paginator $list): Json
    {
        return json([
            'code'    => CodeEnum::SUCCESS->value,
            'message' => '操作成功',
            'data'    => [
                'items' => $list->getCollection(),
                'total' => $list->total(),
                'limit' => $list->listRows(),
            ]
        ]);
    }
}
