<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\TestCase;
use yii2\framework\starter\extensions\tests\Provider\LayerProvider;
use yii2\framework\starter\extensions\tests\Support\{FileTree, Json, ScaffoldProject};

use function array_diff;
use function array_intersect_key;
use function array_keys;
use function array_merge;
use function array_values;
use function is_array;
use function ksort;

/**
 * Tests for each layer applied to a project built from `yii2-framework/starter` by the `vendor/bin/scaffold` console
 * application of `php-forge/scaffold`.
 *
 * {@see LayerProvider} for test case data providers.
 */
final class LayerTest extends TestCase
{
    private const array SECTIONS = ['require' => true, 'require-dev' => true, 'scripts' => true];

    /**
     * @param array<string, mixed> $composer
     */
    #[DataProviderExternal(LayerProvider::class, 'layers')]
    public function testAddWritesTheFilesAndTheComposerSections(string $layer, array $composer): void
    {
        $project = ScaffoldProject::create("layer-{$layer}");
        $project->add($layer);

        $modes = [];

        foreach ($project->filesWhere('provider', ScaffoldProject::PACKAGE) as $file => $state) {
            $modes[$file] = is_array($state) ? $state['mode'] ?? null : null;
        }

        ksort($modes);

        self::assertSame(
            LayerProvider::FILES[$layer] ?? null,
            $modes,
            'Files and modes must match.',
        );
        self::assertEquals(
            $composer,
            array_intersect_key($project->composerJson(), self::SECTIONS),
            'Composer sections must match.',
        );
        self::assertSame(
            0,
            $project->run('status', '--exit-code')->exitCode,
            'Project must have no drift.',
        );
    }

    /**
     * @param array<string, mixed> $composer
     */
    #[DataProviderExternal(LayerProvider::class, 'layers')]
    public function testRemoveAndPruneLeaveTheProjectAsBefore(string $layer, array $composer): void
    {
        $project = ScaffoldProject::create("remove-{$layer}");
        $files = FileTree::files($project->path('.'));
        $project->add($layer);

        self::assertSame(
            0,
            $project->run('remove', ScaffoldProject::PACKAGE, '--yes')->exitCode,
            'Remove must succeed.',
        );
        self::assertSame(
            0,
            $project->run('prune', '--force')->exitCode,
            'Prune must succeed.',
        );
        self::assertSame(
            [],
            array_values(array_diff(FileTree::files($project->path('.')), $files, ['.gitignore'])),
            'No file of the layer must stay.',
        );

        foreach (array_keys($composer) as $section) {
            self::assertContains(
                Json::find($project->composerJson(), $section),
                [null, []],
                "Section '{$section}' must be taken back.",
            );
        }
    }

    public function testTheTwoLayersAreTakenTogether(): void
    {
        $project = ScaffoldProject::create('layer-both');
        $project->add('debug', 'user');

        $expected = array_keys(array_merge(...array_values(LayerProvider::FILES)));

        self::assertEqualsCanonicalizing(
            $expected,
            array_keys($project->filesWhere('provider', ScaffoldProject::PACKAGE)),
            'Files of both layers must be written.',
        );
    }
}
