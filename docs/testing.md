# Testing

What this package distributes is `scaffold.json` and the files under `layers/`: configuration, without a class. The
suite applies the manifest with the engine that applies it in a project, [`php-forge/scaffold`][scaffold], over the
files of [`yii2-framework/starter`][starter], and starts the result with the extensions installed in `vendor/`. What an
extension does is tested in its own repository.

## Run the checks

```bash
composer tests          # PHPUnit
composer static         # PHPStan on the layers and the tests
composer ecs-check      # coding standard
composer rector-check   # Rector, without changing files
```

On PHP 8.6 install the development requirements with `composer update --ignore-platform-req=php`.

## How the suite works

- `tests/Support/ScaffoldProject.php` builds a project under `runtime/tests/<name>` with the starter applied, and runs
  `vendor/bin/scaffold` and `php yii` in it as child processes. The project uses the packages in the `vendor/` of this
  repository and loads `app\` from its own `src/`, where the scaffold copied the classes of the starter.
- The starter does not autoload its classes from `vendor/`: `phpstan.neon` names their directory in `scanDirectories`.
- `php-forge/scaffold` is a development requirement with its Composer plugin disabled in `allow-plugins`: nothing is
  scaffolded into this repository.

| Tests             | Cover                                                                                                                                    |
| ----------------- | ---------------------------------------------------------------------------------------------------------------------------------------- |
| `ManifestTest`    | The group, the recommended layer, the requirements, that every file is shipped, and that a layer has no PHP but its configuration files. |
| `LayerTest`       | For each layer: the files and their modes, the sections of `composer.json`, and that `remove` with `prune` takes them back.              |
| `DebugConfigTest` | The module in the application the starter builds with `YII_ENV` `dev`, `prod` and `test`, and an option another file adds.               |
| `UserConfigTest`  | The merged web configuration: identity, account links, address of the mailed links, a missing key, and who sees the account list.        |
| `UserConsoleTest` | The Composer scripts of the layer around `php yii migrate`, run twice.                                                                   |

## What is not covered

The suite sends no HTTP request. Before a release, create a project with the installer for each frontend, with both
layers, start it with `php yii serve`, and check by hand:

1. The installer prints the credentials once, and `git status` lists neither the key nor the role assignments.
2. `/`, `/account/login`, `/account/register` and `/debug` answer, and `/user/login` answers 404.
3. The administrator signs in, and the navigation links to the account list; an ordinary account does not see the link.
4. A registration writes a message to `runtime/mail/` whose link confirms the account.
5. With `YII_ENV=prod`, `/debug` answers 404.
6. A project without a layer of this package has no account link, and `/account/login` and `/debug` answer 404.

[Back to documentation](../README.md#documentation)

[scaffold]: https://github.com/php-forge/scaffold
[starter]: https://github.com/yii2-framework/starter
