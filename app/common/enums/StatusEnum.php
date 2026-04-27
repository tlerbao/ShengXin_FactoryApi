<?php

namespace app\common\enums;

enum StatusEnum: int
{
/**
     * 启用
     */
    case ENABLE = 1;

/**
     * 禁用
     */
    case DISABLE = 2;

    public function name(): string
    {
        return match ($this) {
            self::ENABLE => '启用',
            self::DISABLE => '禁用',
        };
    }

    public function value(): int
    {
        return match ($this) {
            self::ENABLE => 1,
            self::DISABLE => 2,
        };
    }

    public function assert(int $value): bool
    {
        return $this->value === $value;
    }
}
