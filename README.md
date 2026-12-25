<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">Starter Extensions</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-framework/starter-extensions/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-extensions/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://github.com/yii2-framework/starter-extensions/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-extensions/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Feature layers for applications built from <code>yii2-framework/starter</code></strong><br>
    <em>Yii extensions installed and configured in one step</em>
</p>

## How it works

This package is a [`php-forge/scaffold`][scaffold] provider for the features of an application built from
[`yii2-framework/starter`][starter]. It ships its files only through named layers, and a project takes any number of the
group `features`:

| Layer   | Extension                        | What the application gets                                                                 |
| ------- | -------------------------------- | ----------------------------------------------------------------------------------------- |
| `debug` | [`yii2-extensions/debug`][debug] | Debug toolbar and debugger panels, in development only. Recommended.                      |
| `user`  | [`yii2-extensions/user`][user]   | User accounts: registration, sign-in, recovery, two-step verification and administration. |

A layer only wires. It adds the Composer requirement, one configuration file per application, which the starter merges
by itself, and the Composer scripts that call the commands of the extension. The code, the views and the commands stay
in `vendor/`, so an update of the extension reaches the application without a change here.

## Quick start

The [installer][installer] offers the layers of this package after the frontend and the runtime, with `debug` already
chosen. To take both without being asked:

```bash
yii-installer new my-app --no-interaction \
    --layer=yii2-framework/starter-frontend:bootstrap \
    --layer=yii2-framework/starter-extensions:debug \
    --layer=yii2-framework/starter-extensions:user
cd my-app
php yii serve
```

The installer creates the first administrator after the migrations and prints its password once. Sign in at
`http://localhost:8080/account/login`; the debugger answers at `http://localhost:8080/debug`.

Without questions the installer adds the recommended layers too: `--layer=yii2-framework/starter-extensions:user` gives
`user` and `debug`, and `--layer=yii2-framework/starter-extensions:none` declines both.

The [installation guide](https://github.com/yii2-framework/starter-extensions/blob/main/docs/installation.md) adds a
layer to a project without the installer, lists the files and settings of each one, and covers the way to production.

## Adding a layer

Each package is the only source of what it owns, so a layer of this package may contain:

- a Composer requirement, in `require`, or in `require-dev` for a development tool;
- one configuration file per application: `config/extensions/<layer>.php` for the web and
  `config/console/extensions/<layer>.php` for the console, each returning a partial Yii configuration;
- Composer scripts that run commands of the extension, safe to repeat;
- lines for `.gitignore`, and an empty placeholder for a directory the extension writes to.

Anything else belongs in the extension: PHP classes, views, migrations, console commands, and data such as roles and
permissions. When the wiring needs a class or a data file, add an option or a command to the extension first. A module
is declared as an array with `class`, so that other files can add options to it. The suite fails on any other PHP file
under `layers/`.

## Documentation

- 📚 [Installation Guide](https://github.com/yii2-framework/starter-extensions/blob/main/docs/installation.md)
- 🧪 [Testing Guide](https://github.com/yii2-framework/starter-extensions/blob/main/docs/testing.md)

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the files under `layers/` and the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-framework/starter-extensions/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-extensions/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-framework/starter-extensions/actions/workflows/quality.yml)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-framework/starter-extensions/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-framework/starter-extensions)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-extensions/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-framework/starter-extensions/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)
[![Join our Subreddit](https://img.shields.io/badge/-Join%20our%20Subreddit-FF4500.svg?style=for-the-badge&logo=reddit&logoColor=white&labelColor=000000)](https://www.reddit.com/r/Yii2/)
[![Join on Telegram](https://img.shields.io/badge/-Join%20on%20Telegram-26A5E4.svg?style=for-the-badge&logo=telegram&logoColor=white&labelColor=000000)](https://t.me/yii_framework_in_english)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)

[debug]: https://github.com/yii2-extensions/debug
[installer]: https://github.com/yii2-framework/installer
[scaffold]: https://github.com/php-forge/scaffold
[starter]: https://github.com/yii2-framework/starter
[user]: https://github.com/yii2-extensions/user
