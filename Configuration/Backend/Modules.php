<?php

// Site Management > BlooTrue: connect the BlooTrue account (admins only).
return [
    'blootrue_connect' => [
        'parent' => 'site',
        'access' => 'admin',
        'path' => '/module/blootrue/connect',
        'iconIdentifier' => 'content-blootrue-widget',
        'labels' => [
            'title' => 'BlooTrue',
            'shortDescription' => 'Connect your BlooTrue account',
        ],
        'routes' => [
            '_default' => ['target' => \BlooLab\Blootrue\Backend\ConnectController::class . '::index'],
            'start' => ['target' => \BlooLab\Blootrue\Backend\ConnectController::class . '::start', 'methods' => ['POST']],
            'return' => ['target' => \BlooLab\Blootrue\Backend\ConnectController::class . '::return'],
            'disconnect' => ['target' => \BlooLab\Blootrue\Backend\ConnectController::class . '::disconnect', 'methods' => ['POST']],
            'refresh' => ['target' => \BlooLab\Blootrue\Backend\ConnectController::class . '::refresh', 'methods' => ['POST']],
        ],
    ],
];
