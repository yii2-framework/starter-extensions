<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests;

use PHPUnit\Framework\TestCase;
use yii2\framework\starter\extensions\tests\Provider\LayerProvider;
use yii2\framework\starter\extensions\tests\Support\{FileTree, Json};

use function array_keys;
use function array_map;
use function dirname;
use function explode;
use function is_array;
use function sort;
use function str_ends_with;
use function str_replace;

/**
 * Tests for what `scaffold.json` and `composer.json` of the package declare: the data the installer reads and the
 * files the layers take.
 */
final class ManifestTest extends TestCase
{
    public function testComposerJsonDevelopsAgainstThePackagesTheLayersRequire(): void
    {
        $composer = Json::decodeFile(dirname(__DIR__) . '/composer.json');
        $layers = Json::find(Json::decodeFile(dirname(__DIR__) . '/scaffold.json'), 'layers');

        self::assertIsArray(
            $layers,
            'Layers must be declared.',
        );

        foreach ($layers as $layer) {
            foreach (['require', 'require-dev'] as $section) {
                $require = is_array($layer) ? Json::find($layer, 'composer', $section) : null;

                foreach (is_array($require) ? $require : [] as $package => $constraint) {
                    self::assertSame(
                        $constraint,
                        Json::find($composer, 'require-dev', (string) $package),
                        "Development requirement '{$package}' must match the layers.",
                    );
                }
            }
        }
    }

    public function testComposerJsonNamesTheManifestAndRequiresTheStarter(): void
    {
        $composer = Json::decodeFile(dirname(__DIR__) . '/composer.json');

        self::assertSame(
            'scaffold.json',
            Json::find($composer, 'extra', 'scaffold', 'manifest'),
            'Manifest path must be named.',
        );
        self::assertSame(
            [
                'php' => '>=8.3',
                'yii2-framework/starter' => '^0.2',
            ],
            Json::find($composer, 'require'),
            'Only PHP and the starter must be required.',
        );
    }

    public function testDebuggerIsTheRecommendedLayerOfTheGroup(): void
    {
        $manifest = Json::decodeFile(dirname(__DIR__) . '/scaffold.json');

        self::assertSame(
            [
                'features' => [
                    'multiple' => true,
                    'summary' => 'Yii extensions installed and configured in the application.',
                ],
            ],
            Json::find($manifest, 'groups'),
            'Group must match.',
        );

        foreach (['debug' => true, 'user' => null] as $layer => $recommended) {
            self::assertSame(
                'features',
                Json::find($manifest, 'layers', $layer, 'group'),
                "Layer '{$layer}' must belong to the group.",
            );
            self::assertSame(
                $recommended,
                Json::find($manifest, 'layers', $layer, 'recommended'),
                "Recommendation of '{$layer}' must match.",
            );
            self::assertSame(
                ['yii2-framework/starter'],
                Json::find($manifest, 'layers', $layer, 'extends'),
                "Layer '{$layer}' must extend the starter.",
            );
        }
    }

    public function testEveryFileUnderLayersIsShipped(): void
    {
        $shipped = [];

        foreach (FileTree::files(dirname(__DIR__) . '/layers') as $file) {
            [$layer, $path] = explode('/', $file, 2) + ['', ''];

            $shipped[$layer][] = str_replace('stubs/gitignore', '.gitignore', $path);
        }

        foreach ($shipped as $layer => $files) {
            sort($files);

            $shipped[$layer] = $files;
        }

        self::assertSame(
            array_map(array_keys(...), LayerProvider::FILES),
            $shipped,
            "Files under 'layers/' must be the ones the tests document.",
        );
    }

    public function testLayersShipNoPhpButOneConfigurationFilePerApplication(): void
    {
        foreach (FileTree::files(dirname(__DIR__) . '/layers') as $file) {
            if (str_ends_with($file, '.php')) {
                self::assertMatchesRegularExpression(
                    '~^([a-z0-9-]+)/config/(?:console/)?extensions/\1\.php$~',
                    $file,
                    'Code, views and data belong in the extension.',
                );
            }
        }
    }
}
