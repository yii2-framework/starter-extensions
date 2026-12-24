<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests;

use app\usecases\shared\view\Navigation;
use Composer\Autoload\ClassLoader;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\base\InvalidConfigException;
use yii\di\Container;
use yii\web\Application;
use yii2\extensions\user\AccountsModule;
use yii2\extensions\user\session\AccountIdentity;
use yii2\framework\starter\extensions\tests\Provider\LayerProvider;
use yii2\framework\starter\extensions\tests\Support\ScaffoldProject;

use function array_column;
use function putenv;
use function random_bytes;
use function unlink;

/**
 * Tests for the web configuration file of the `user` layer, merged by the `config/web.php` of the starter.
 *
 * {@see LayerProvider} for test case data providers.
 */
final class UserConfigTest extends TestCase
{
    private static ClassLoader $loader;
    private static ScaffoldProject $project;

    public static function setUpBeforeClass(): void
    {
        self::$project = ScaffoldProject::create('user-config');
        self::$project->add('user');
        self::$project->writeCookieValidationKey();

        $loader = require self::$project->path('vendor/autoload.php');

        self::assertInstanceOf(
            ClassLoader::class,
            $loader,
            'Project must have a class loader.',
        );

        self::$loader = $loader;
    }

    public static function tearDownAfterClass(): void
    {
        self::$loader->unregister();
    }

    public function testAccountListIsLinkedOnlyForTheAdministratorTheCommandsCreate(): void
    {
        self::assertSame(
            0,
            self::$project->php('yii', 'account/create-admin-role', 'administrator')->exitCode,
            'Role must be created.',
        );

        $app = self::application();
        $user = $app->getUser();
        $auth = $app->getAuthManager();
        $role = $auth?->getRole('administrator');

        self::assertNotNull(
            $role,
            'Web application must read the role the console wrote.',
        );

        $auth?->assign($role, 1);
        $user->setIdentity(AccountIdentity::fromRow(['id' => 1, 'auth_key' => 'key']));

        self::assertContains(
            '/account/admin',
            array_column(Navigation::items($user), 'route'),
            'Administrator must see the entry.',
        );

        $user->setIdentity(AccountIdentity::fromRow(['id' => 2, 'auth_key' => 'key']));

        self::assertNotContains(
            '/account/admin',
            array_column(Navigation::items($user), 'route'),
            'Ordinary account must not see the entry.',
        );
    }

    #[DataProviderExternal(LayerProvider::class, 'urls')]
    public function testLinksStartWithTheConfiguredAddress(string|null $url, string $expected): void
    {
        putenv($url === null ? 'APP_URL' : "APP_URL={$url}");

        $module = self::application()->getModule('account');

        self::assertInstanceOf(
            AccountsModule::class,
            $module,
            'Module must be mounted.',
        );
        self::assertSame(
            $expected,
            $module->confirmationUrl,
            'Address must match.',
        );
    }

    public function testNavigationAndSignInPointAtTheModule(): void
    {
        $user = self::application()->getUser();

        self::assertSame(
            AccountIdentity::class,
            $user->identityClass,
            'Identity must be the one of the extension.',
        );
        self::assertFalse(
            $user->enableAutoLogin,
            'Cookie-based login must be off.',
        );
        self::assertSame(
            ['/account/login'],
            $user->loginUrl,
            'Guests must be sent to the module.',
        );

        $routes = Navigation::accountRoutes();

        self::assertSame(
            ['/account/admin', '/account/login', '/account/logout', '/account/register'],
            [$routes->index, $routes->login, $routes->logout, $routes->signup],
            'Navigation must link to the module.',
        );
    }

    public function testThrowInvalidConfigExceptionWhenTheKeyIsMissing(): void
    {
        unlink(self::$project->path('config/keys/totp-primary.key'));

        $this->expectException(InvalidConfigException::class);
        $this->expectExceptionMessage("run 'php yii account/key config/keys/totp-primary.key' in a new project.");

        self::application();
    }

    protected function setUp(): void
    {
        self::$project->write('config/keys/totp-primary.key', random_bytes(32));
    }

    protected function tearDown(): void
    {
        putenv('APP_URL');

        Yii::$app = null;
        Yii::$container = new Container();
    }

    /**
     * Creates the web application of the project.
     */
    private static function application(): Application
    {
        $config = require self::$project->path('config/web.php');

        self::assertIsArray(
            $config,
            'Configuration must be an array.',
        );

        return new Application($config);
    }
}
