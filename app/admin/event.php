<?php
// admin模块事件配置文件
use app\admin\event\OperateLogEvent;
use app\admin\event\listener\OperateLogListener;
use app\admin\event\AttachmentEvent;
use app\admin\event\listener\AttachmentListener;
use app\admin\event\CronExecuteEvent;
use app\admin\event\listener\CronExecuteListener;
use app\admin\event\listener\CronNotificationListener;
use app\admin\event\listener\CrmActivityListener;

return [
    OperateLogEvent::class => [
        OperateLogListener::class,
    ],
    AttachmentEvent::class => [
        AttachmentListener::class,
    ],
    CronExecuteEvent::class => [
        CronExecuteListener::class,
        CronNotificationListener::class,
    ],
    // CRM活动事件监听
    'CustomerTagAdd' => [
        CrmActivityListener::class . '@onCustomerTagAdd',
    ],
    'CustomerTagRemove' => [
        CrmActivityListener::class . '@onCustomerTagRemove',
    ],
    'OrderCreate' => [
        CrmActivityListener::class . '@onOrderCreate',
    ],
    'OrderCancel' => [
        CrmActivityListener::class . '@onOrderCancel',
    ],
    'OrderComplete' => [
        CrmActivityListener::class . '@onOrderComplete',
    ],
    'ReceivableAdd' => [
        CrmActivityListener::class . '@onReceivableAdd',
    ],
    'ReceivableConfirm' => [
        CrmActivityListener::class . '@onReceivableConfirm',
    ],
    'ServiceCreate' => [
        CrmActivityListener::class . '@onServiceCreate',
    ],
    'ServiceStart' => [
        CrmActivityListener::class . '@onServiceStart',
    ],
    'ServiceComplete' => [
        CrmActivityListener::class . '@onServiceComplete',
    ],
];
