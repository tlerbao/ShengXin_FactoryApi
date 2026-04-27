<?php

namespace app\common\controller\options;

use app\common\controller\options\OptionInterface;

class Module implements OptionInterface
{
    public function get()
    {
        $modules = [
            [
                'label' => '默认',
                'value' => 'default'
            ]
        ];

        if (is_dir($path = app_path('admin/controller'))) {
            $data = scandir($path);
            foreach ($data as $value) {
                if ($value != '.' && $value != '..' && is_dir($path . DIRECTORY_SEPARATOR . $value)) {
                    $modules[] = [
                        'label' => $value,
                        'value' => $value
                    ];
                }
            }
        }

        return $modules;
    }
}
