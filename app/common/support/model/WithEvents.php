<?php

declare(strict_types=1);

namespace app\common\support\model;

use Closure;

/**
 * base operate
 */
trait WithEvents
{
    protected ?Closure $beforeGetList = null;

    protected ?Closure $afterFirstBy = null;

    /**
     *
     * @param Closure $closure
     * @return $this
     */
    public function setBeforeGetList(Closure $closure): static
    {
        $this->setOption('beforeGetList', $closure);

        return $this;
    }

    /**
     *
     * @param Closure $closure
     * @return $this
     */
    public function setAfterFirstBy(Closure $closure): static
    {
        $this->setOption('afterFirstBy', $closure);

        return $this;
    }
}
