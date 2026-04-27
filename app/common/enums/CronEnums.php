<?php

namespace app\common\enums;

/**
 * 定时任务相关枚举
 */
class CronEnums
{
    /**
     * 任务状态
     */
    const STATUS_ENABLED = 1;    // 启用
    const STATUS_DISABLED = 0;   // 禁用

    /**
     * 重叠执行
     */
    const OVERLAP_ALLOWED = 1;   // 允许重叠执行
    const OVERLAP_DENIED = 0;    // 禁止重叠执行

    /**
     * 日志状态
     */
    const LOG_STATUS_SUCCESS = 1; // 成功
    const LOG_STATUS_FAILED = 0;  // 失败




    /**
     * 获取状态选项
     */
    public static function getStatusOptions(): array
    {
        return [
            self::STATUS_ENABLED => '启用',
            self::STATUS_DISABLED => '禁用',
        ];
    }

    /**
     * 获取重叠执行选项
     */
    public static function getOverlapOptions(): array
    {
        return [
            self::OVERLAP_ALLOWED => '允许',
            self::OVERLAP_DENIED => '禁止',
        ];
    }

    /**
     * 获取日志状态选项
     */
    public static function getLogStatusOptions(): array
    {
        return [
            self::LOG_STATUS_SUCCESS => '成功',
            self::LOG_STATUS_FAILED => '失败',
        ];
    }

    /**
     * 根据状态值获取状态文本
     */
    public static function getStatusText(int $status): string
    {
        return match ($status) {
            self::LOG_STATUS_SUCCESS => '成功',
            self::LOG_STATUS_FAILED => '失败',
            default => '未知',
        };
    }
}
