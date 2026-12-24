<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests\Support;

use RuntimeException;

use function array_diff_key;
use function array_filter;
use function array_values;
use function copy;
use function dirname;
use function fclose;
use function file_get_contents;
use function file_put_contents;
use function getenv;
use function is_array;
use function is_dir;
use function is_file;
use function is_resource;
use function mkdir;
use function proc_close;
use function proc_open;
use function str_replace;
use function var_export;

use const PHP_BINARY;

/**
 * A project built from `yii2-framework/starter` with this package installed, driven by the `vendor/bin/scaffold`
 * console application of `php-forge/scaffold`.
 *
 * The project lives under `runtime/tests/`. Its `vendor/composer/installed.php`, which the console application reads to
 * find the providers, names the starter that Composer installed for this repository and a copy of what this package
 * distributes: `composer.json`, `scaffold.json` and `layers/`. Its `vendor/autoload.php` loads the packages of this
 * repository and `app\` from the `src/` of the project, as in an application, so the `yii` script and the configuration
 * of the project run too.
 */
final readonly class ScaffoldProject
{
    public const string PACKAGE = 'yii2-framework/starter-extensions';
    public const string STARTER = 'yii2-framework/starter';

    private function __construct(
        private string $repository,
        private string $root,
    ) {}

    /**
     * Adds layers of this package to the project.
     *
     * @throws RuntimeException if the scaffold refuses them.
     */
    public function add(string ...$layers): void
    {
        $options = [];

        foreach ($layers as $layer) {
            $options[] = "--layer={$layer}";
        }

        $result = $this->run('add', self::PACKAGE, '--yes', ...$options);

        if ($result->exitCode !== 0) {
            throw new RuntimeException(
                "Unable to add the layers: {$result->output}{$result->errorOutput}",
            );
        }
    }

    /**
     * Returns the decoded `composer.json` of the project.
     *
     * @return array<mixed>
     */
    public function composerJson(): array
    {
        return Json::decode($this->read('composer.json'));
    }

    /**
     * Creates a project that allows only the starter, and applies the starter.
     *
     * @param string $name Directory name under `runtime/tests/`; an existing directory is removed first.
     *
     * @throws RuntimeException if a file cannot be written or the starter cannot be applied.
     */
    public static function create(string $name): self
    {
        $repository = dirname(__DIR__, 2);

        $root = "{$repository}/runtime/tests/{$name}";
        $package = 'vendor/' . self::PACKAGE;

        FileTree::remove($root);

        $project = new self($repository, $root);

        foreach (['composer.json', 'scaffold.json'] as $file) {
            $project->copyFrom("{$repository}/{$file}", "{$package}/{$file}");
        }

        foreach (FileTree::files("{$repository}/layers") as $file) {
            $project->copyFrom("{$repository}/layers/{$file}", "{$package}/layers/{$file}");
        }

        $installed = [
            'versions' => [
                self::STARTER => [
                    'install_path' => "{$repository}/vendor/" . self::STARTER,
                    'pretty_version' => '0.2.x-dev',
                ],
                self::PACKAGE => [
                    'install_path' => $project->path($package),
                    'pretty_version' => 'dev-main',
                ],
            ],
        ];

        $project->write(
            'vendor/composer/installed.php',
            '<?php return ' . var_export($installed, true) . ";\n",
        );
        $project->write(
            'vendor/autoload.php',
            '<?php require ' . var_export("{$repository}/vendor/autoload.php", true) . ";\n"
            . <<<'PHP'
            $loader = new Composer\Autoload\ClassLoader();
            $loader->addPsr4('app\\', dirname(__DIR__) . '/src');
            $loader->register(true);

            return $loader;

            PHP,
        );
        $project->write(
            'vendor/yiisoft/extensions.php',
            '<?php return require ' . var_export("{$repository}/vendor/yiisoft/extensions.php", true) . ";\n",
        );
        $project->write(
            'composer.json',
            <<<JSON
            {
                "name": "app/project",
                "type": "project",
                "extra": {
                    "scaffold": {
                        "allowed-packages": [
                            "yii2-framework/starter"
                        ]
                    }
                }
            }
            JSON,
        );

        $result = $project->run('sync');

        if ($result->exitCode !== 0) {
            throw new RuntimeException(
                "Unable to apply the starter: {$result->errorOutput}",
            );
        }

        return $project;
    }

    /**
     * Returns the files `vendor/bin/scaffold status --format=json` reports, keyed by destination.
     *
     * @throws RuntimeException if the report has no `files` object.
     *
     * @return array<mixed>
     */
    public function files(): array
    {
        $result = $this->run('status', '--format=json');
        $files = Json::find(Json::decode($result->output), 'files');

        if (!is_array($files)) {
            throw new RuntimeException(
                "Unexpected status report: {$result->output}",
            );
        }

        return $files;
    }

    /**
     * Returns the files of the status report whose `$key` holds `$value`, keyed by destination.
     *
     * @param string $key Key of a file entry: `provider`, `mode` or `status`.
     *
     * @return array<mixed>
     */
    public function filesWhere(string $key, string $value): array
    {
        return array_filter(
            $this->files(),
            static fn(mixed $state): bool => is_array($state) && ($state[$key] ?? null) === $value,
        );
    }

    public function path(string $file): string
    {
        return "{$this->root}/{$file}";
    }

    /**
     * Runs a PHP script in a child process whose working directory is the project, as Composer runs `@php`.
     *
     * The variables `COMPOSER` and `COMPOSER_VENDOR_DIR` are left out of its environment: they would point the scaffold
     * at another `composer.json` or vendor directory.
     *
     * @throws RuntimeException if the process cannot be started or its output cannot be read.
     */
    public function php(string ...$arguments): CommandResult
    {
        $output = "{$this->root}.out";
        $errorOutput = "{$this->root}.err";

        $process = proc_open(
            [PHP_BINARY, ...array_values($arguments)],
            [
                0 => ['pipe', 'r'],
                1 => ['file', $output, 'w'],
                2 => ['file', $errorOutput, 'w'],
            ],
            $pipes,
            $this->root,
            array_diff_key(getenv(), ['COMPOSER' => true, 'COMPOSER_VENDOR_DIR' => true]),
        );

        if (!is_resource($process)) {
            throw new RuntimeException(
                'Unable to start PHP.',
            );
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $exitCode = proc_close($process);

        return new CommandResult(
            $exitCode,
            self::contents($output),
            self::contents($errorOutput),
        );
    }

    /**
     * @throws RuntimeException if the file cannot be read.
     */
    public function read(string $file): string
    {
        return self::contents($this->path($file));
    }

    /**
     * Runs `vendor/bin/scaffold` of this repository in the project.
     *
     * @throws RuntimeException if the process cannot be started or its output cannot be read.
     */
    public function run(string ...$arguments): CommandResult
    {
        return $this->php(
            "{$this->repository}/vendor/bin/scaffold",
            '--no-ansi',
            "--working-dir={$this->root}",
            ...array_values($arguments),
        );
    }

    /**
     * @throws RuntimeException if the file or its directory cannot be written.
     */
    public function write(string $file, string $content): void
    {
        self::makeDirectory(dirname($this->path($file)));

        if (file_put_contents($this->path($file), $content) === false) {
            throw new RuntimeException(
                "Unable to write '{$file}'.",
            );
        }
    }

    /**
     * Sets the cookie validation key, which the Composer plugin of Yii writes in a real project.
     */
    public function writeCookieValidationKey(): void
    {
        $this->write(
            'config/params.php',
            str_replace(
                "'cookieValidationKey' => ''",
                "'cookieValidationKey' => 'test'",
                $this->read('config/params.php'),
            ),
        );
    }

    private static function contents(string $file): string
    {
        $content = is_file($file) ? file_get_contents($file) : false;

        if ($content === false) {
            throw new RuntimeException(
                "Unable to read '{$file}'.",
            );
        }

        return $content;
    }

    private function copyFrom(string $source, string $file): void
    {
        self::makeDirectory(dirname($this->path($file)));

        if (!copy($source, $this->path($file))) {
            throw new RuntimeException(
                "Unable to copy '{$source}'.",
            );
        }
    }

    private static function makeDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new RuntimeException(
                "Unable to create '{$directory}'.",
            );
        }
    }
}
