<?php

namespace CraftCms\Revamp\Tests;

use CraftCms\Revamp\ConfigObjectUpdater;
use PHPUnit\Framework\TestCase;

class ConfigObjectUpdaterTest extends TestCase
{
    public function test_it_moves_fluent_settings_into_config_objects(): void
    {
        $updater = new ConfigObjectUpdater;

        $contents = <<<'PHP'
<?php

use craft\config\GeneralConfig;
use craft\helpers\App;

return GeneralConfig::create()
    ->defaultWeekStartDay(1)
    // Keep queries shallow
    ->maxGraphqlDepth(10)
    ->cpTrigger(App::env('CP_TRIGGER') ?: 'admin') // custom trigger
    ->enableGql(false)
    ->extraAllowedFileExtensions([
        'mbox',
        'xml',
    ])
    ->maxUploadFileSize('25M')
    ->devMode(App::env('DEV_MODE'))->useEmailAsUsername()
    ->enableGraphQlCaching(false)
    ->aliases(['@web' => App::env('PRIMARY_SITE_URL')])
    ->backupDbOnUpdate(false);
PHP;

        [$contents, $moved, $hasDynamicSettings] = $updater->update($contents);

        self::assertSame(<<<'PHP'
<?php

use craft\config\GeneralConfig;
use craft\helpers\App;
use CraftCms\Cms\Config\AssetsConfig;
use CraftCms\Cms\Config\BackupsConfig;
use CraftCms\Cms\Config\GqlConfig;
use CraftCms\Cms\Config\RoutingConfig;
use CraftCms\Cms\Config\UsersConfig;

return GeneralConfig::create()
    ->defaultWeekStartDay(1)
    ->gql(GqlConfig::create()
        // Keep queries shallow
        ->maxDepth(10)
        ->enabled(false)
        ->enableCaching(false)
    )
    ->routing(RoutingConfig::create()->cpTrigger(App::env('CP_TRIGGER') ?: 'admin')) // custom trigger
    ->assets(AssetsConfig::create()
        ->extraAllowedFileExtensions([
            'mbox',
            'xml',
        ])
        ->maxUploadFileSize('25M')
    )
    ->devMode(App::env('DEV_MODE'))->users(UsersConfig::create()->useEmailAsUsername())
    ->aliases(['@web' => App::env('PRIMARY_SITE_URL')])
    ->backups(BackupsConfig::create()->onUpdate(false));
PHP, $contents);
        self::assertSame(['maxGraphqlDepth', 'enableGql', 'enableGraphQlCaching', 'cpTrigger', 'extraAllowedFileExtensions', 'maxUploadFileSize', 'useEmailAsUsername', 'backupDbOnUpdate'], $moved);
        self::assertFalse($hasDynamicSettings);

        // The config objects’ own settings, such as `cpTrigger`, aren’t old names
        self::assertSame([], $updater->remainingSettings($contents));
    }

    public function test_it_moves_array_settings_into_config_objects(): void
    {
        $updater = new ConfigObjectUpdater;

        $contents = <<<'PHP'
<?php

return [
    '*' => [
        // Admin URL
        'cpTrigger' => 'admin',
        "maxGraphqlDepth" => 10,
        'devMode' => false,
        'enableGql' => App::env('GQL') ?? false, // off by default
        'allowedFileExtensions' => ['jpg', 'png'],
        'loginPath' => 'login'
    ],
    'production' => ['devMode' => false, 'defaultCpLanguage' => 'nl', 'tempAssetUploadFs' => 'temp'],
    // Craft typecasts the old settings, so strings become the values it would have set
    'staging' => ['runQueueAutomatically' => 'off', 'maxBackups' => 'false', 'maxGraphqlDepth' => '5'],
];
PHP;

        [$contents, $moved, $hasDynamicSettings] = $updater->update($contents);

        self::assertSame(<<<'PHP'
<?php

use CraftCms\Cms\Config\AssetsConfig;
use CraftCms\Cms\Config\BackupsConfig;
use CraftCms\Cms\Config\CpConfig;
use CraftCms\Cms\Config\GqlConfig;
use CraftCms\Cms\Config\QueueConfig;
use CraftCms\Cms\Config\RoutingConfig;

return [
    '*' => [
        'routing' => RoutingConfig::create()
            // Admin URL
            ->cpTrigger('admin')
            ->loginPath('login'),
        "gql" => GqlConfig::create()
            ->maxDepth(10)
            ->enabled(App::env('GQL') ?? false), // off by default
        'devMode' => false,
        'assets' => AssetsConfig::create()->allowedFileExtensions(['jpg', 'png']),
    ],
    'production' => ['devMode' => false, 'cp' => CpConfig::create()->defaultLanguage('nl'), 'assets' => AssetsConfig::create()->tempUploadDisk('temp')],
    // Craft typecasts the old settings, so strings become the values it would have set
    'staging' => ['queue' => QueueConfig::create()->runAutomatically(false), 'backups' => BackupsConfig::create()->max(false), 'gql' => GqlConfig::create()->maxDepth(5)],
];
PHP, $contents);
        self::assertSame(['cpTrigger', 'loginPath', 'maxGraphqlDepth', 'enableGql', 'allowedFileExtensions', 'defaultCpLanguage', 'tempAssetUploadFs', 'runQueueAutomatically', 'maxBackups'], $moved);
        self::assertFalse($hasDynamicSettings);
        self::assertSame([], $updater->remainingSettings($contents));
    }

    public function test_it_leaves_settings_it_cant_move_safely(): void
    {
        $updater = new ConfigObjectUpdater;

        $contents = <<<'PHP'
<?php

$gql = fn () => ['maxGraphqlDepth' => 5];

return GeneralConfig::create()
    ->gql(\CraftCms\Cms\Config\GqlConfig::create()->maxBatchSize(5))
    ->enableGql(false)
    ->when(App::env('DEV'), fn (GeneralConfig $config) => $config->cpTrigger('dev'))
    ->merge(['queueName' => 'craft'])
    // Line breaks inside strings are left alone
    ->systemTemplateCss('body {
    color: red;
}')
    ->maxSlugIncrement(5)
;
PHP;

        [$updated, $moved, $hasDynamicSettings] = $updater->update($contents);

        self::assertSame(str_replace(<<<'PHP'
    // Line breaks inside strings are left alone
    ->systemTemplateCss('body {
    color: red;
}')
    ->maxSlugIncrement(5)
PHP, <<<'PHP'
    ->cp(CpConfig::create()
        // Line breaks inside strings are left alone
        ->systemTemplateCss('body {
    color: red;
}')
    )
    ->slugs(SlugsConfig::create()->maxIncrement(5))
PHP, str_replace("<?php\n\n", "<?php\n\nuse CraftCms\\Cms\\Config\\CpConfig;\nuse CraftCms\\Cms\\Config\\SlugsConfig;\n\n", $contents)), $updated);
        self::assertSame(['systemTemplateCss', 'maxSlugIncrement'], $moved);
        self::assertFalse($hasDynamicSettings);
        self::assertSame([
            'maxGraphqlDepth' => 'gql.maxDepth',
            'enableGql' => 'gql.enabled',
            'cpTrigger' => 'routing.cpTrigger',
            'queueName' => 'queue.name',
        ], $updater->remainingSettings($updated));

        [$updated, $moved, $hasDynamicSettings] = $updater->update(<<<'PHP'
<?php

$shared = (function () {
    return ['cpTrigger' => 'admin'];
})();

return [
    $setting => 10,
    'maxGraphqlDepth' => 10,
    // Craft splits this into an array, which the fluent method doesn't
    'extraNameSuffixes' => 'Jr,Sr',
    ...$shared,
];
PHP);

        self::assertSame(<<<'PHP'
<?php

use CraftCms\Cms\Config\GqlConfig;

$shared = (function () {
    return ['cpTrigger' => 'admin'];
})();

return [
    $setting => 10,
    'gql' => GqlConfig::create()->maxDepth(10),
    // Craft splits this into an array, which the fluent method doesn't
    'extraNameSuffixes' => 'Jr,Sr',
    ...$shared,
];
PHP, $updated);
        self::assertTrue($hasDynamicSettings);
        self::assertSame([
            'cpTrigger' => 'routing.cpTrigger',
            'extraNameSuffixes' => 'users.extraNameSuffixes',
        ], $updater->remainingSettings($updated));
    }

    public function test_it_imports_config_classes_unless_their_names_are_taken(): void
    {
        [$updated] = (new ConfigObjectUpdater)->update(<<<'PHP'
<?php

namespace site;

use CraftCms\Cms\Config\RoutingConfig;
use App\Config\GqlConfig;
use Foo\{Bar, Baz as ImagesConfig};

// Site config
return GeneralConfig::create()
    ->maxGraphqlDepth(10)
    ->cpTrigger('cms')
    ->upscaleImages(false)
    ->queueName('q');
PHP);

        self::assertSame(<<<'PHP'
<?php

namespace site;

use CraftCms\Cms\Config\RoutingConfig;
use App\Config\GqlConfig;
use Foo\{Bar, Baz as ImagesConfig};
use CraftCms\Cms\Config\QueueConfig;

// Site config
return GeneralConfig::create()
    ->gql(\CraftCms\Cms\Config\GqlConfig::create()->maxDepth(10))
    ->routing(RoutingConfig::create()->cpTrigger('cms'))
    ->images(\CraftCms\Cms\Config\ImagesConfig::create()->upscale(false))
    ->queue(QueueConfig::create()->name('q'));
PHP, $updated);

        // Imports go above the comments that describe the first statement, and need a line of their own
        self::assertSame(
            "<?php\n\nuse CraftCms\\Cms\\Config\\GqlConfig;\n\n// Site config\nreturn ['gql' => GqlConfig::create()->maxDepth(10)];",
            (new ConfigObjectUpdater)->update("<?php\n\n// Site config\nreturn ['maxGraphqlDepth' => 10];")[0],
        );
        self::assertSame(
            "<?php return ['gql' => \\CraftCms\\Cms\\Config\\GqlConfig::create()->maxDepth(10)];",
            (new ConfigObjectUpdater)->update("<?php return ['maxGraphqlDepth' => 10];")[0],
        );
    }

    public function test_it_maps_settings_the_yii2_adapter_renamed_to_their_final_names(): void
    {
        self::assertSame('gql.enableCaching', ConfigObjectUpdater::newName('enableGraphQlCaching'));
        self::assertSame('backups.onUpdate', ConfigObjectUpdater::newName('backupDbOnUpdate'));
        self::assertSame('routing.invalidUserTokenPath', ConfigObjectUpdater::newName('activateAccountFailurePath'));
        self::assertSame('assets.tempUploadDisk', ConfigObjectUpdater::newName('tempAssetUploadFs'));
        self::assertNull(ConfigObjectUpdater::newName('allowAutoUpdates'));
        self::assertNull(ConfigObjectUpdater::newName('devMode'));
    }
}
