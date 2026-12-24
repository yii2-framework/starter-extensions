<?php

declare(strict_types=1);

namespace yii2\framework\starter\extensions\tests;

use PHPUnit\Framework\TestCase;
use yii2\framework\starter\extensions\tests\Support\{Json, ScaffoldProject};

use function array_slice;
use function explode;
use function implode;
use function preg_match;
use function strlen;

/**
 * Tests for the Composer scripts of the `user` layer, run command by command in a project that has it, as Composer runs
 * them around `php yii migrate`.
 */
final class UserConsoleTest extends TestCase
{
    private ScaffoldProject $project;

    public function testScriptsPrepareANewProjectAndChangeNothingWhenRepeated(): void
    {
        $this->script('post-create-project-cmd');

        $key = $this->project->read('config/keys/totp-primary.key');

        self::assertSame(
            32,
            strlen($key),
            'Key must have 32 bytes.',
        );

        $migration = $this->project->php('yii', 'migrate', '--interactive=0');

        self::assertSame(
            0,
            $migration->exitCode,
            "Default migration must create the account tables: {$migration->output}",
        );
        self::assertSame(
            1,
            preg_match('/^  Username: admin\n  Password: \S+$/m', $this->script('post-migrate-cmd')),
            'Credentials must be printed.',
        );
        self::assertSame(
            [1 => ['administrator']],
            require $this->project->path('rbac/assignments.php'),
            'Account must have the role.',
        );

        $items = $this->project->read('rbac/items.php');

        self::assertStringNotContainsString(
            'Password',
            $this->script('post-create-project-cmd') . $this->script('post-migrate-cmd'),
            'Repeated scripts must create no account.',
        );
        self::assertSame(
            [$key, $items],
            [$this->project->read('config/keys/totp-primary.key'), $this->project->read('rbac/items.php')],
            'Repeated scripts must keep the key and the role.',
        );
    }

    protected function setUp(): void
    {
        $this->project = ScaffoldProject::create('user-console');
        $this->project->add('user');
    }

    /**
     * Runs the commands of a script the layer wrote into `composer.json` and returns what they print.
     */
    private function script(string $name): string
    {
        $commands = Json::find($this->project->composerJson(), 'scripts', $name);
        $output = [];

        self::assertIsArray(
            $commands,
            "Script '{$name}' must be declared.",
        );

        foreach ($commands as $command) {
            self::assertIsString(
                $command,
                'Command must be a string.',
            );
            self::assertStringStartsWith(
                '@php yii ',
                $command,
                'Command must be one of the application.',
            );

            $result = $this->project->php(...array_slice(explode(' ', $command), 1));

            self::assertSame(
                0,
                $result->exitCode,
                "'{$command}' must succeed: {$result->output}{$result->errorOutput}",
            );

            $output[] = $result->output;
        }

        return implode('', $output);
    }
}
