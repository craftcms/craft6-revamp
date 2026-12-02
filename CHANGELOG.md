# Release Notes

## Unreleased

- The command now requires `craftcms/cms` `^6.0.0-beta.3`.
- The command now moves general config settings that Craft 6 grouped into config objects (such as `maxGraphqlDepth`, `cpTrigger`, and `defaultCpLanguage`) into `->gql()`, `->routing()`, `->cp()`, and the other config object calls. Settings it can’t move safely are listed as next steps.
- The command now removes general config settings that no longer do anything in Craft 6 (such as `csrfTokenName`, `usePathInfo`, and `useFileLocks`), and flags the ones that only `craftcms/yii2-adapter` still reads (such as `devMode`, `securityKey`, `trustedHosts`, and `resourceBasePath`), with what replaces each one.
- The email transport next step now mentions that projects using `yii2-adapter` can set `MAIL_MAILER=craft-transport` in `.env`.

## 1.3.1 - 2026-10-29

- Removed the “Run artisan craft:setup:publish” next step, since `composer update` already runs it through the `post-autoload-dump` scripts the command adds.
- The command now flags general config settings that moved into Laravel config (`timezone`, `defaultCookieDomain`, `blowfishHashCost`, `phpSessionName`, `systemMessageTemplate`, `elevatedSessionDuration`, and `testToEmailAddress`), and says where each one goes.
- The command now flags references to the renamed `CRAFT_DB_*`, `CRAFT_DEV_MODE`, and `CRAFT_SECURITY_KEY` environment variables outside `.env`, in config files, `.github/`, Docker files, `.platform*`, `fly.toml`, and `render.yaml`.
- The command now flags filesystem, mail transport, and logging plugins that Laravel disks, mailers, and logging channels replace.

## 1.3.0 - 2026-10-29

- The command now rewrites `dirname(__DIR__)`-based paths in `config/craft/general.php` to `base_path()` or `public_path()`, and removes the `omitScriptNameInUrls`, `pathParam`, and `enableTwigSandbox` settings.
- The command now sets `APP_ENV` and `APP_URL` in `.env`, maps `CRAFT_DB_TABLE` to `DB_TABLE_PREFIX`, and renames the variables in `.env.example*` files too.
- The command now removes `yiisoft/yii2-shell` from `composer.json`.
- The command now adds `/public/vendor/craft`, `/public/storage`, and `/storage/*.key` to `.gitignore`.
- Filesystem disk suggestions now use `public_path()`, `base_path()`, `storage_path()`, and `env()` instead of Craft aliases and `$ENV_VAR` references.
- The command now asks before continuing if the project has uncommitted Git changes, or if `bootstrap/` or `config/craft/` already exist.
- The command now shows the customized lines of `index.php` and `bootstrap.php` that will be lost.
- The command now reports which packages that require `craftcms/cms` have a Craft 6 version on Packagist.
- The command now suggests next steps for multi-environment and app-type config files, `db.php`, Yii config in `app.php`, `routes.php`, custom HTMLPurifier configs, category groups, tag groups, and global sets, and the email transport.
- Next steps are now wrapped to the terminal width.
- The next steps now end with running `artisan craft:up`.
- Steps with nothing to do now say so.

## 1.2.0 - 2026-09-20

- The command now creates Laravel’s default configuration files, and suggests updating `config/filesystems.php` based on the previously-defined Craft filesystems. ([#5](https://github.com/craftcms/craft6-revamp/pull/5))

## 1.1.1 - 2026-07-07

- Improved the Next Steps formatting.

## 1.1.0 - 2026-07-07

- Added suggestion to add `loginPath` to `config/craft/general.php`.

## 1.0.0 - 2026-05-06

- Initial release with support for Craft CMS 6.0.0-alpha.1
