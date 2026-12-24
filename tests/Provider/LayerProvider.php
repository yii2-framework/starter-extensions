<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests\Provider;

/**
 * Data provider for the test cases of the layers.
 *
 * Provides what each layer writes into a project and into its `composer.json`, the environments of the debugger, the
 * permissions of the administrator and the values of `APP_URL`.
 */
final class LayerProvider
{
    /**
     * Destinations each layer writes and their modes.
     */
    public const array FILES = [
        'debug' => [
            'config/extensions/debug.php' => 'replace',
        ],
        'user' => [
            '.gitignore' => 'append',
            'config/console/extensions/user.php' => 'replace',
            'config/extensions/user.php' => 'preserve',
            'rbac/.gitkeep' => 'replace',
        ],
    ];

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function environments(): iterable
    {
        yield 'dev' => ['dev', true];
        yield 'prod' => ['prod', false];
        yield 'test' => ['test', false];
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function layers(): iterable
    {
        yield 'debug' => [
            'debug',
            [
                'require-dev' => ['yii2-extensions/debug' => '^0.3'],
            ],
        ];
        yield 'user' => [
            'user',
            [
                'require' => ['yii2-extensions/user' => '^0.1'],
                'scripts' => [
                    'post-create-project-cmd' => ['@php yii account/key config/keys/totp-primary.key'],
                    'post-migrate-cmd' => [
                        '@php yii account/create-admin-role administrator',
                        '@php yii account/create-admin admin admin@example.com administrator',
                    ],
                ],
            ],
        ];
    }

    /**
     * @return iterable<string, array{string|null, string}>
     */
    public static function urls(): iterable
    {
        yield 'default' => [null, 'http://localhost:8080/account/confirm'];
        yield 'empty' => ['', 'http://localhost:8080/account/confirm'];
        yield 'production' => ['https://accounts.example.com', 'https://accounts.example.com/account/confirm'];
        yield 'trailing slash' => ['http://localhost:8081/', 'http://localhost:8081/account/confirm'];
    }
}
