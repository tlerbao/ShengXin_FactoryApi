<?php

use app\common\event\LoginLogEvent;
use app\common\event\listener\LoginLogListener;

return [
    LoginLogEvent::class => [
        LoginLogListener::class,
    ],
];
