<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii\debug\Module;
use yii2\framework\starter\extensions\tests\Provider\LayerProvider;
use yii2\framework\starter\extensions\tests\Support\{Json, ScaffoldProject};

/**
 * Tests for the configuration file of the `debug` layer, merged by the `config/web.php` of the starter.
 *
 * {@see LayerProvider} for test case data providers.
 */
final class DebugConfigTest extends TestCase
{
    /**
     * Creates the web application in a child process, because `YII_ENV` is a constant. A second file adds an option to
     * the module, as the runtime layers do.
     */
    #[DataProviderExternal(LayerProvider::class, 'environments')]
    public function testModuleIsMountedInDevelopmentOnly(string $environment, bool $mounted): void
    {
        $project = ScaffoldProject::create('debug-config');
        $project->add('debug');
        $project->writeCookieValidationKey();
        $project->write(
            'config/extensions/runtime.php',
            "<?php return ['modules' => ['debug' => ['allowedIPs' => ['192.0.2.1']]]];\n",
        );
        $project->write(
            'probe.php',
            <<<'PHP'
            <?php

            define('YII_ENV', $argv[1]);
            define('YII_DEBUG', YII_ENV !== 'prod');

            require 'vendor/autoload.php';

            $app = new yii\web\Application(require 'config/web.php');
            $module = $app->getModule('debug');

            echo json_encode(
                [
                    'bootstrap' => in_array('debug', $app->bootstrap, true),
                    'class' => $module === null ? null : $module::class,
                    'option' => in_array('192.0.2.1', $module->allowedIPs ?? [], true),
                ],
            );

            PHP,
        );

        $result = $project->php('probe.php', $environment);

        self::assertSame(
            0,
            $result->exitCode,
            "Application must start: {$result->output}{$result->errorOutput}",
        );
        self::assertSame(
            [
                'bootstrap' => $mounted,
                'class' => $mounted ? Module::class : null,
                'option' => $mounted,
            ],
            Json::decode($result->output),
            'Module state must match.',
        );
    }
}
