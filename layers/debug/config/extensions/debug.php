<?php

declare(strict_types=1);

use yii\debug\Module;

// The `debug` layer of `yii2-framework/starter-extensions`; `config/web.php` merges this file, and drops the module
// again unless `YII_ENV` is `dev`.
return [
    'bootstrap' => ['debug'],
    'modules' => [
        // an array, so that the options other files give for the module are merged into it.
        'debug' => [
            'class' => Module::class,
        ],
    ],
];
