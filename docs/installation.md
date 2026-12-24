# Installation guide

This guide adds the layers of `yii2-framework/starter-extensions` to an application created from
[`yii2-framework/starter`][starter], and lists what each layer writes and what you can change.

## Requirements

- An application built from `yii2-framework/starter` `0.2` or later: its `config/web.php` and `config/console.php` merge
  the files under `config/extensions/` and `config/console/extensions/`. A project from an older version keeps its own
  copies of both files: update them by hand first, as the
  [configuration reference](https://github.com/yii2-framework/starter/blob/main/docs/configuration.md#extension-points)
  of the starter shows.
- PHP `8.3` or later. The `debug` layer needs the `intl` extension; the `user` layer needs 64-bit PHP with Argon2id and
  the `filter`, `pdo`, `sodium` and `xmlwriter` extensions.

## Add a layer

The [installer][installer] runs these steps. By hand, in the project:

```bash
composer require yii2-framework/starter-extensions:^0.1
vendor/bin/scaffold add yii2-framework/starter-extensions --layer=debug --layer=user          # shows the plan
vendor/bin/scaffold add yii2-framework/starter-extensions --layer=debug --layer=user --yes    # applies it
composer update                                                                               # installs the extensions
```

Name only the layers you want. The `user` layer needs three more steps:

```bash
composer run-script post-create-project-cmd    # writes the authenticator key
php yii migrate                                # creates the account tables
composer run-script post-migrate-cmd           # creates the role and the first administrator
```

## The `debug` layer

| File                          | Mode      | Contents                                                |
| ----------------------------- | --------- | ------------------------------------------------------- |
| `config/extensions/debug.php` | `replace` | Declares the `debug` module and adds it to `bootstrap`. |

The package goes to `require-dev`, as the extension asks. The starter drops the module unless `YII_ENV` is `dev`,
whatever a file declares, so with `YII_ENV=prod` the debugger does not answer and its package is not needed. A server
installed with `composer install --no-dev` must set `YII_ENV=prod`: without it the starter runs in development and stops
because the module class is missing.

To set an option, such as `allowedIPs`, add a file of your own, for example `config/extensions/local.php`: the options
are merged into the module.

```php
return [
    'modules' => [
        'debug' => [
            'historySize' => 100,
        ],
    ],
];
```

The Inertia layers of [`yii2-framework/starter-frontend`][frontend] and the layers of
[`yii2-framework/starter-runtime`][runtime] add their options in the same way.

## The `user` layer

| File                                 | Mode       | Contents                                                                                       |
| ------------------------------------ | ---------- | ---------------------------------------------------------------------------------------------- |
| `config/extensions/user.php`         | `preserve` | The `account` module, the identity, the authorization manager and the links of the navigation. |
| `config/console/extensions/user.php` | `replace`  | The `account` commands, the migrations and the same authorization manager.                     |
| `rbac/.gitkeep`                      | `replace`  | Empty: `yii\rbac\PhpManager` writes to this directory and does not create it.                  |
| `.gitignore`                         | `append`   | `/config/keys/` and `/rbac/assignments.php`.                                                   |

A `preserve` file is yours from the start. A `replace` file is updated by a release of this package until you edit it.

| Composer script           | Command the layer adds                                               | Effect                                                               |
| ------------------------- | -------------------------------------------------------------------- | -------------------------------------------------------------------- |
| `post-create-project-cmd` | `php yii account/key config/keys/totp-primary.key`                   | Writes the key that encrypts the authenticator secrets.              |
| `post-migrate-cmd`        | `php yii account/create-admin-role administrator`                    | Creates the staff permissions and the role `administrator`.          |
| `post-migrate-cmd`        | `php yii account/create-admin admin admin@example.com administrator` | Creates the first administrator and prints its random password once. |

Every command belongs to the extension and changes nothing when it runs again. Composer runs neither script on `install`
or `update`, so a deployment never gets a new key by accident. For another username or email address, change the last
command in `composer.json` before you run it.

### Roles

`yii\rbac\PhpManager` keeps the roles in `rbac/items.php`, which you commit, and who holds them in
`rbac/assignments.php`, which Git ignores: it names account IDs, so it belongs to one database. Delete it together with
the database. The navigation shows the account list to accounts with the permission `accounts.view`.

### Address of the links

The confirmation, recovery and email change links start with `http://localhost:8080`, the address of `php yii serve` and
of the `starter-runtime` layers. They never take the host of the request. Set the environment variable `APP_URL` for
another address:

```bash
APP_URL=http://localhost:8081 php yii serve --port=8081
```

The layers of `starter-runtime` pass `APP_URL` to the container and follow `APP_PORT`. Only `localhost`, `127.0.0.1` and
`[::1]` accept `http`; any other host needs `https`. Open the application at the same host the links use: a browser does
not share the session between `localhost` and `127.0.0.1`.

### Mail

The messages use the `mailer` component, and the `senderEmail` and `senderName` parameters of `config/params.php`. In
development the mailer of the starter writes each message to `runtime/mail/` instead of sending it. Open the `.eml` file
with a mail client: its text is encoded, so a link copied from the raw file is broken.

### Before production

- Set `APP_URL` to the `https` address of the application, and configure a real mail transport.
- Copy `config/keys/totp-primary.key` to the server, readable by the user PHP runs as, and back it up. Without the key,
  accounts with two-step verification cannot sign in, and the application does not start.
- Replace `My Application` in `config/extensions/user.php` with the name the authenticator app should show.
- When several servers run the application, configure `yii\rbac\DbManager` in both files instead of `PhpManager`.

The [configuration guide](https://github.com/yii2-extensions/user/blob/main/docs/configuration.md) of the extension
describes every route, option, limit and view.

## Removing a layer

```bash
vendor/bin/scaffold remove yii2-framework/starter-extensions --layer=user --yes
vendor/bin/scaffold prune --force
composer update
```

Without `--layer`, `remove` takes out every layer of the package. `prune` deletes the files of the layer you did not
edit; until then its configuration stays active. A file you edited stays after `prune`, and `config/extensions/user.php`
is one as soon as you set the name the authenticator app shows: it still names classes of the extension, so delete it,
and `config/console/extensions/user.php` if you edited that one, before `composer update` removes the package. Otherwise
the application stops when it starts. The account tables, the key and the roles stay, but Git no longer ignores
`config/keys/` and `rbac/assignments.php`: delete them, or ignore them yourself, before the next commit.

[Back to documentation](../README.md#documentation)

[frontend]: https://github.com/yii2-framework/starter-frontend
[installer]: https://github.com/yii2-framework/installer
[runtime]: https://github.com/yii2-framework/starter-runtime
[starter]: https://github.com/yii2-framework/starter
