<?php

declare(strict_types=1);

use app\usecases\shared\view\AccountRoutes;
use yii\base\InvalidConfigException;
use yii\rbac\PhpManager;
use yii2\extensions\user\AccountsModule;
use yii2\extensions\user\admin\StaffPermission;
use yii2\extensions\user\factor\Authenticator;
use yii2\extensions\user\link\{LinkSender, MailDelivery};
use yii2\extensions\user\session\{AccountIdentity, PasswordAdmission};

// The `user` layer of `yii2-framework/starter-extensions`; `config/web.php` merges this file.
$key = dirname(__DIR__) . '/keys/totp-primary.key';

if (!is_file($key)) {
    throw new InvalidConfigException(
        "The authenticator key '{$key}' does not exist. Restore it from a backup, or run 'php yii account/key config/keys/totp-primary.key' in a new project.",
    );
}

/** @var array{senderEmail: string, senderName: string} $params */
$params = require dirname(__DIR__) . '/params.php';
$from = [$params['senderEmail'] => $params['senderName']];

// address the mailed links open, never taken from the request; any host other than loopback requires HTTPS.
$url = getenv('APP_URL');
$url = is_string($url) && $url !== '' ? rtrim($url, '/') : 'http://localhost:8080';

return [
    'components' => [
        // roles in `rbac/`; `config/console/extensions/user.php` names the same manager.
        'authManager' => [
            'class' => PhpManager::class,
        ],
        'user' => [
            'identityClass' => AccountIdentity::class,
            'loginUrl' => ['/account/login'],
        ],
    ],
    'container' => [
        'definitions' => [
            // the account links of the navigation; the account list is shown to who may open it.
            AccountRoutes::class => [
                'index' => '/account/admin',
                'indexPermission' => StaffPermission::VIEW->value,
                'login' => '/account/login',
                'logout' => '/account/logout',
                'signup' => '/account/register',
            ],
        ],
    ],
    'modules' => [
        'account' => [
            'class' => AccountsModule::class,
            // the first argument is the name the authenticator app shows.
            'authenticator' => new Authenticator('My Application', 'primary', ['primary' => file_get_contents($key)]),
            'confirmationDelivery' => new MailDelivery('Confirm your email address', $from),
            'confirmationUrl' => "{$url}/account/confirm",
            'emailChange' => new LinkSender(
                "{$url}/account/verify-email",
                new MailDelivery('Verify your new email address', $from),
            ),
            'enableAdministration' => true,
            'enableHomeLink' => true,
            'enableProfile' => true,
            'enableRegistration' => true,
            'loginAdmission' => new PasswordAdmission(),
            'passwordReset' => new LinkSender(
                "{$url}/account/reset",
                new MailDelivery('Reset your password', $from),
            ),
            'signedInRoute' => '/site/home',
        ],
    ],
];
