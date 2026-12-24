<?php

declare(strict_types=1);

use yii\rbac\PhpManager;
use yii2\extensions\user\console\AccountController;

// The `user` layer of `yii2-framework/starter-extensions`; `config/console.php` merges this file.
return [
    'components' => [
        // the same manager as in `config/extensions/user.php`: the commands write the roles the web application reads.
        'authManager' => [
            'class' => PhpManager::class,
        ],
    ],
    'controllerMap' => [
        'account' => AccountController::class,
        'migrate' => [
            'migrationNamespaces' => ['yii2\extensions\user\migration'],
        ],
    ],
];
