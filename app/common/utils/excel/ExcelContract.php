<?php

declare(strict_types=1);

namespace app\common\excel;

interface ExcelContract
{
    public function headers(): array;

    public function sheets();

    public function download();
}
