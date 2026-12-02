<?php

namespace CraftCms\Revamp;

/**
 * Moves general config settings that Craft 6 renamed into config objects, such as `maxGraphqlDepth` into
 * `->gql(\CraftCms\Cms\Config\GqlConfig::create()->maxDepth(...))`.
 *
 * Settings are only moved where they’re set in a `GeneralConfig::create()` chain, or in the array the config file
 * returns (including each environment’s array of a multi-environment config). Anything else is left for
 * remainingSettings() to report.
 */
class ConfigObjectUpdater
{
    /**
     * `GeneralConfig::RENAMED_SETTINGS` from craftcms/cms: old setting names, mapped to the config object and the
     * setting they moved to.
     */
    const RENAMED_SETTINGS = [
        'accessibilityDefaults' => 'cp.accessibilityDefaults',
        'actionTrigger' => 'routing.actionTrigger',
        'activateAccountSuccessPath' => 'routing.activateAccountSuccessPath',
        'activityRetentionDuration' => 'garbageCollection.activityRetentionDuration',
        'addTrailingSlashesToUrls' => 'routing.addTrailingSlashesToUrls',
        'allowedFileExtensions' => 'assets.allowedFileExtensions',
        'allowUppercaseInSlug' => 'slugs.allowUppercase',
        'authGuard' => 'security.authGuard',
        'authPasswordBroker' => 'security.authPasswordBroker',
        'autoLoginAfterAccountActivation' => 'users.autoLoginAfterAccountActivation',
        'backupCommand' => 'backups.command',
        'backupCommandFormat' => 'backups.commandFormat',
        'backupOnUpdate' => 'backups.onUpdate',
        'baseCpUrl' => 'routing.baseCpUrl',
        'brokenImagePath' => 'images.brokenPath',
        'compiledTemplatesPath' => 'templates.compiledPath',
        'convertFilenamesToAscii' => 'assets.convertFilenamesToAscii',
        'cooldownDuration' => 'security.cooldownDuration',
        'cpHeadTags' => 'cp.headTags',
        'cpIconPath' => 'cp.iconPath',
        'cpLogoPath' => 'cp.logoPath',
        'cpTrigger' => 'routing.cpTrigger',
        'defaultCpLanguage' => 'cp.defaultLanguage',
        'defaultCpLocale' => 'cp.defaultLocale',
        'defaultImageQuality' => 'images.defaultQuality',
        'defaultRateLimit' => 'security.defaultRateLimit',
        'defaultRateLimitDuration' => 'security.defaultRateLimitDuration',
        'defaultTemplateExtensions' => 'templates.defaultExtensions',
        'defaultTokenDuration' => 'security.defaultTokenDuration',
        'deferPublicRegistrationPassword' => 'users.deferPublicRegistrationPassword',
        'disable2fa' => 'security.disable2fa',
        'disabledUtilities' => 'cp.disabledUtilities',
        'enableGql' => 'gql.enabled',
        'enableGraphqlCaching' => 'gql.enableCaching',
        'enableGraphqlIntrospection' => 'gql.enableIntrospection',
        'enableTemplateCaching' => 'templates.enableCaching',
        'extraAllowedFileExtensions' => 'assets.extraAllowedFileExtensions',
        'extraFileKinds' => 'assets.extraFileKinds',
        'extraLastNamePrefixes' => 'users.extraLastNamePrefixes',
        'extraNameSalutations' => 'users.extraNameSalutations',
        'extraNameSuffixes' => 'users.extraNameSuffixes',
        'filenameWordSeparator' => 'assets.filenameWordSeparator',
        'gqlTypePrefix' => 'gql.typePrefix',
        'imageDriver' => 'images.driver',
        'imageEditorRatios' => 'images.editorRatios',
        'indexTemplateFilenames' => 'templates.indexFilenames',
        'invalidLoginWindowDuration' => 'security.invalidLoginWindowDuration',
        'invalidUserTokenPath' => 'routing.invalidUserTokenPath',
        'lazyGqlTypes' => 'gql.lazyTypes',
        'limitAutoSlugsToAscii' => 'slugs.limitAutoToAscii',
        'loginPath' => 'routing.loginPath',
        'logoutPath' => 'routing.logoutPath',
        'lowPriorityQueueName' => 'queue.lowPriorityName',
        'maxBackups' => 'backups.max',
        'maxGraphqlBatchSize' => 'gql.maxBatchSize',
        'maxGraphqlComplexity' => 'gql.maxComplexity',
        'maxGraphqlDepth' => 'gql.maxDepth',
        'maxGraphqlResults' => 'gql.maxResults',
        'maxInvalidLogins' => 'security.maxInvalidLogins',
        'maxSlugIncrement' => 'slugs.maxIncrement',
        'maxUploadFileSize' => 'assets.maxUploadFileSize',
        'oauthProviders' => 'users.oauthProviders',
        'optimizeImageFilesize' => 'images.optimizeFilesize',
        'pageTrigger' => 'routing.pageTrigger',
        'partialTemplatesPath' => 'templates.partialsPath',
        'postCpLoginRedirect' => 'routing.postCpLoginRedirect',
        'postLoginRedirect' => 'routing.postLoginRedirect',
        'postLogoutRedirect' => 'routing.postLogoutRedirect',
        'prefixGqlRootTypes' => 'gql.prefixRootTypes',
        'preserveCmykColorspace' => 'images.preserveCmykColorspace',
        'preserveExifData' => 'images.preserveExifData',
        'preserveImageColorProfiles' => 'images.preserveColorProfiles',
        'preventUserEnumeration' => 'security.preventUserEnumeration',
        'previewTokenDuration' => 'security.previewTokenDuration',
        'privateTemplateTrigger' => 'templates.privateTrigger',
        'purgePendingUsersDuration' => 'garbageCollection.purgePendingUsersDuration',
        'purgeUnsavedDraftsDuration' => 'garbageCollection.purgeUnsavedDraftsDuration',
        'queueName' => 'queue.name',
        'rememberUsernameDuration' => 'security.rememberUsernameDuration',
        'restoreCommand' => 'backups.restoreCommand',
        'revAssetUrls' => 'assets.revUrls',
        'rotateImagesOnUploadByExifData' => 'images.rotateOnUploadByExifData',
        'runQueueAutomatically' => 'queue.runAutomatically',
        'sanitizeCpImageUploads' => 'assets.sanitizeCpImageUploads',
        'sanitizeSvgUploads' => 'assets.sanitizeSvgUploads',
        'setGraphqlDatesToSystemTimeZone' => 'gql.setDatesToSystemTimeZone',
        'setPasswordPath' => 'routing.setPasswordPath',
        'setPasswordRequestPath' => 'routing.setPasswordRequestPath',
        'setPasswordSuccessPath' => 'routing.setPasswordSuccessPath',
        'showFirstAndLastNameFields' => 'users.showFirstAndLastNameFields',
        'siteToken' => 'routing.siteToken',
        'slugWordSeparator' => 'slugs.wordSeparator',
        'softDeleteDuration' => 'garbageCollection.softDeleteDuration',
        'storeUserIps' => 'security.storeUserIps',
        'systemTemplateCss' => 'cp.systemTemplateCss',
        'tempAssetUploadDisk' => 'assets.tempUploadDisk',
        'tokenParam' => 'routing.tokenParam',
        'trackedQueueNames' => 'queue.trackedNames',
        'transformGifs' => 'images.transformGifs',
        'transformSvgs' => 'images.transformSvgs',
        'trashedAssetDisk' => 'assets.trashDisk',
        'uploadChunkSize' => 'assets.uploadChunkSize',
        'uploader' => 'assets.uploader',
        'uploadSessionDisk' => 'assets.uploadSessionDisk',
        'uploadSessionDuration' => 'assets.uploadSessionDuration',
        'upscaleImages' => 'images.upscale',
        'useEmailAsUsername' => 'users.useEmailAsUsername',
        'useSslOnTokenizedUrls' => 'routing.useSslOnTokenizedUrls',
        'verifyEmailPath' => 'routing.verifyEmailPath',
        'verifyEmailSuccessPath' => 'routing.verifyEmailSuccessPath',
    ];

    /**
     * Settings craftcms/yii2-adapter renamed to a setting that later moved into a config object.
     */
    const ADAPTER_RENAMED_SETTINGS = [
        'activateAccountFailurePath' => 'invalidUserTokenPath',
        'backupDbOnUpdate' => 'backupOnUpdate',
        'enableGraphQlCaching' => 'enableGraphqlCaching',
        'tempAssetUploadFs' => 'tempAssetUploadDisk',
    ];

    /**
     * Config object settings whose fluent methods don’t take strings. Old names are typecast before they’re set
     * (`'false'` becomes `false`), so string values for these need to be converted, or left for the user.
     */
    private const TYPES = [
        'array' => ['assets.allowedFileExtensions', 'assets.extraAllowedFileExtensions', 'assets.extraFileKinds', 'cp.accessibilityDefaults', 'cp.disabledUtilities', 'cp.headTags', 'images.editorRatios', 'queue.trackedNames', 'templates.defaultExtensions', 'templates.indexFilenames', 'users.extraLastNamePrefixes', 'users.extraNameSalutations', 'users.extraNameSuffixes', 'users.oauthProviders'],
        'bool' => ['assets.convertFilenamesToAscii', 'assets.revUrls', 'assets.sanitizeCpImageUploads', 'assets.sanitizeSvgUploads', 'backups.onUpdate', 'gql.enableCaching', 'gql.enableIntrospection', 'gql.enabled', 'gql.lazyTypes', 'gql.prefixRootTypes', 'gql.setDatesToSystemTimeZone', 'images.optimizeFilesize', 'images.preserveCmykColorspace', 'images.preserveColorProfiles', 'images.preserveExifData', 'images.rotateOnUploadByExifData', 'images.transformGifs', 'images.transformSvgs', 'images.upscale', 'queue.runAutomatically', 'routing.addTrailingSlashesToUrls', 'security.disable2fa', 'security.preventUserEnumeration', 'security.storeUserIps', 'slugs.allowUppercase', 'slugs.limitAutoToAscii', 'templates.enableCaching', 'users.autoLoginAfterAccountActivation', 'users.deferPublicRegistrationPassword', 'users.showFirstAndLastNameFields', 'users.useEmailAsUsername'],
        'int' => ['assets.uploadChunkSize', 'assets.uploadSessionDuration', 'gql.maxBatchSize', 'gql.maxComplexity', 'gql.maxDepth', 'gql.maxResults', 'images.defaultQuality', 'slugs.maxIncrement'],
        'int|false' => ['backups.max', 'security.defaultRateLimit', 'security.maxInvalidLogins'],
    ];

    private const OPENING_TOKENS = ['(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE];

    private const NAME_TOKENS = [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED];

    private string $contents;

    /** @var array<string, string> The class name to write for each config object, short if it’s imported */
    private array $classNames = [];

    /** @var array<int, array{0: int|string, 1: string, 2: int}> Tokens as [id, text, offset], with single characters as their own id */
    private array $tokens;

    /**
     * Returns the new name of a renamed setting, such as `gql.maxDepth`, or `null` if it wasn’t renamed.
     */
    public static function newName(string $setting): ?string
    {
        return self::RENAMED_SETTINGS[self::ADAPTER_RENAMED_SETTINGS[$setting] ?? $setting] ?? null;
    }

    /**
     * Returns the fluent group call that sets a renamed setting, such as
     * `->gql(\CraftCms\Cms\Config\GqlConfig::create()->maxDepth(…))`.
     */
    public static function example(string $setting): string
    {
        [$group, $name] = explode('.', self::newName($setting));

        return sprintf('->%s(%s::create()->%s(…))', $group, self::configClass($group), $name);
    }

    /**
     * Moves renamed settings into config objects, combining the ones that move into the same object.
     *
     * @return array{0: string, 1: string[], 2: bool} The updated contents, the moved settings, and whether settings
     *                                             arrays have dynamic keys or spreads that may set renamed settings
     */
    public function update(string $contents): array
    {
        $this->tokenize($contents);
        $containers = $this->chains();
        $hasDynamicSettings = false;

        foreach ($this->settingsArrays() as $array) {
            $containers[] = $array;
            $hasDynamicSettings = $hasDynamicSettings || $array['dynamic'];
        }

        $planned = [];
        $moved = [];

        foreach ($containers as $container) {
            $groups = [];

            foreach ($container['items'] as $item) {
                $newName = self::newName($item['setting']);

                if ($newName === null) {
                    continue;
                }

                [$group, $name] = explode('.', $newName);

                // Leave settings for a config object that’s already set here, rather than set it twice
                if (in_array($group, $container['names'])) {
                    continue;
                }

                $value = $this->value($item, $newName);

                // Leave values that the fluent method would read differently than the old setting did
                if ($value === false) {
                    continue;
                }

                $groups[$group][] = $item + ['name' => $name, 'replacement' => $value] + $this->layout($item);
            }

            foreach ($groups as $group => $items) {
                $planned[] = [$group, $items, $container['type']];
                array_push($moved, ...array_column($items, 'setting'));
            }
        }

        [$this->classNames, $edits] = $this->imports(array_values(array_unique(array_column($planned, 0))));

        foreach ($planned as [$group, $items, $type]) {
            array_push($edits, ...$this->groupEdits($group, $items, $type));
        }

        usort($edits, fn (array $a, array $b) => $b[0] <=> $a[0]);

        foreach ($edits as [$from, $to, $text]) {
            $contents = substr_replace($contents, $text, $from, $to - $from);
        }

        return [$contents, array_values(array_unique($moved)), $hasDynamicSettings];
    }

    /**
     * Returns the renamed settings that are still set or read under their old names, mapped to their new names.
     * Settings of config object chains, such as `RoutingConfig::create()->loginPath()`, don’t count.
     *
     * @return array<string, string>
     */
    public function remainingSettings(string $contents): array
    {
        $this->tokenize($contents);

        // Ranges of config object chains, whose settings may share a name with a renamed setting
        $ranges = [];
        foreach ($this->createCalls() as [$class, $start, $end]) {
            if (! preg_match('/(^|\\\\)GeneralConfig$/', $class)) {
                $ranges[] = [$start, $end];
            }
        }

        $remaining = [];

        foreach ($this->tokens as $i => [$id, $text]) {
            $setting = match (true) {
                $id === T_STRING && in_array($this->tokens[$this->prev($i)][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]) => $text,
                $id === T_CONSTANT_ENCAPSED_STRING && $this->tokens[$this->next($i)][0] === T_DOUBLE_ARROW => substr($text, 1, -1),
                default => null,
            };

            if ($setting === null || ($newName = self::newName($setting)) === null) {
                continue;
            }

            foreach ($ranges as [$start, $end]) {
                if ($i > $start && $i < $end) {
                    continue 2;
                }
            }

            $remaining[$setting] = $newName;
        }

        return $remaining;
    }

    private static function configClass(string $group): string
    {
        return '\\CraftCms\\Cms\\Config\\'.ucfirst($group).'Config';
    }

    /**
     * Imports the config classes with `use` statements, so the config reads like Craft’s own
     * (`->gql(GqlConfig::create()->maxDepth(10))`). Classes whose short names are already taken keep their fully
     * qualified names.
     *
     * @param  string[]  $groups
     * @return array{0: array<string, string>, 1: list<array{0: int, 1: int, 2: string}>} The class name to write
     *                                                                                  for each group, and the edit that adds the imports
     */
    private function imports(array $groups): array
    {
        [$imported, $offset, $afterImports] = $this->parseImports();
        $names = [];
        $new = [];

        foreach ($groups as $group) {
            $class = ltrim(self::configClass($group), '\\');
            $short = substr(strrchr($class, '\\'), 1);
            $existing = $imported[strtolower($short)] ?? null;

            if ($existing !== null ? strcasecmp($existing, $class) === 0 : $offset !== null) {
                $names[$group] = $short;

                if ($existing === null) {
                    $new[] = "use $class;";
                }
            } else {
                $names[$group] = '\\'.$class;
            }
        }

        if ($new === []) {
            return [$names, []];
        }

        sort($new);
        $text = $afterImports ? "\n".implode("\n", $new) : implode("\n", $new)."\n\n";

        return [$names, [[$offset, $offset, $text]]];
    }

    /**
     * Returns the file’s class imports (lowercase alias => class), and where to add more: after the last `use`
     * statement, or above the first statement. The offset is `null` if there’s nowhere safe to add them.
     *
     * @return array{0: array<string, string>, 1: int|null, 2: bool}
     */
    private function parseImports(): array
    {
        $imports = [];
        $lastImportEnd = null;
        $firstStatement = null;
        $depth = 0;

        for ($i = 0; $this->tokens[$i][0] !== null; $i++) {
            $id = $this->tokens[$i][0];

            if (in_array($id, ['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $depth++;
            } elseif ($id === '}') {
                $depth--;
            }

            if ($depth !== 0 || in_array($id, [T_OPEN_TAG, T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }

            // A closure’s `use (...)` isn't an import
            if (in_array($id, [T_NAMESPACE, T_DECLARE, T_USE], true) && ($id !== T_USE || $this->tokens[$this->next($i)][0] !== '(')) {
                $text = '';
                for ($j = $i + 1; ! in_array($this->tokens[$j][0], [';', null], true); $j++) {
                    // A braced namespace: leave its imports alone
                    if ($id === T_NAMESPACE && $this->tokens[$j][0] === '{') {
                        return [$imports, null, false];
                    }

                    $text .= in_array($this->tokens[$j][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $this->tokens[$j][1];
                }

                if ($id === T_USE) {
                    $lastImportEnd = $this->end($j);
                    $this->parseImport(trim(preg_replace('/\s+/', ' ', $text)), $imports);
                }

                $i = $j;

                continue;
            }

            $firstStatement ??= $i;
        }

        if ($lastImportEnd !== null) {
            return [$imports, $lastImportEnd, true];
        }

        if ($firstStatement === null) {
            return [$imports, null, false];
        }

        // Above the statement’s line, and the comment lines right above it, which describe it
        $offset = $this->tokens[$firstStatement][2];
        $lineStart = strrpos(substr($this->contents, 0, $offset), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;

        if (trim(substr($this->contents, $lineStart, $offset - $lineStart)) !== '') {
            return [$imports, null, false];
        }

        while ($lineStart > 0) {
            $prevStart = strrpos(substr($this->contents, 0, $lineStart - 1), "\n");
            $prevStart = $prevStart === false ? 0 : $prevStart + 1;

            if (! preg_match('/^[ \t]*(?:\/\/|#(?!\[))/', substr($this->contents, $prevStart, $lineStart - 1 - $prevStart))) {
                break;
            }

            $lineStart = $prevStart;
        }

        return [$imports, $lineStart, false];
    }

    /**
     * Adds the classes a `use` statement imports, such as `Foo\Bar as Baz` or `Foo\{Bar, Baz}`.
     *
     * @param  array<string, string>  $imports
     */
    private function parseImport(string $statement, array &$imports): void
    {
        if (preg_match('/^(?:function|const)\b/i', $statement)) {
            return;
        }

        [$prefix, $list] = preg_match('/^([^{]*)\{(.*)\}$/', $statement, $match)
            ? [rtrim(trim($match[1]), '\\').'\\', $match[2]]
            : ['', $statement];

        foreach (explode(',', $list) as $part) {
            if (preg_match('/^\\\\?([\w\\\\]+)(?:\s+as\s+(\w+))?$/i', trim($part), $match)) {
                $class = ltrim($prefix.$match[1], '\\');
                $alias = $match[2] ?? substr(strrchr("\\$class", '\\'), 1);
                $imports[strtolower($alias)] = $class;
            }
        }
    }

    private function tokenize(string $contents): void
    {
        $this->contents = $contents;
        $this->tokens = [];
        $offset = 0;

        foreach (token_get_all($contents) as $token) {
            [$id, $text] = is_array($token) ? $token : [$token, $token];
            $this->tokens[] = [$id, $text, $offset];
            $offset += strlen($text);
        }

        // A sentinel, so next() always lands on a token
        $this->tokens[] = [null, '', $offset];
    }

    /**
     * Returns the `GeneralConfig::create()` chains, with the calls they make.
     *
     * @return list<array{type: string, items: list<array<string, mixed>>, names: string[], dynamic: bool}>
     */
    private function chains(): array
    {
        $chains = [];

        foreach ($this->createCalls() as [$class, $start, $end, $calls]) {
            if (preg_match('/(^|\\\\)GeneralConfig$/', $class)) {
                $chains[] = ['type' => 'fluent', 'items' => $calls, 'names' => array_column($calls, 'setting'), 'dynamic' => false];
            }
        }

        return $chains;
    }

    /**
     * Returns the `SomeClass::create()` chains: the class name, the token range, and the method calls.
     *
     * @return list<array{0: string, 1: int, 2: int, 3: list<array<string, mixed>>}>
     */
    private function createCalls(): array
    {
        $chains = [];

        foreach ($this->tokens as $i => [$id, $text]) {
            if (! in_array($id, self::NAME_TOKENS, true) || ! str_ends_with($text, 'Config')) {
                continue;
            }

            $colons = $this->next($i);
            $create = $this->next($colons);
            $open = $this->next($create);

            if ($this->tokens[$colons][0] !== T_DOUBLE_COLON || strtolower($this->tokens[$create][1]) !== 'create' || $this->tokens[$open][0] !== '(') {
                continue;
            }

            $end = $this->matching($open);
            $calls = [];

            if ($this->tokens[$end][0] === null) {
                continue;
            }

            for ($arrow = $this->next($end); in_array($this->tokens[$arrow][0], [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR], true); $arrow = $this->next($end)) {
                $name = $this->next($arrow);
                $open = $this->next($name);

                if ($this->tokens[$name][0] !== T_STRING || $this->tokens[$open][0] !== '(') {
                    break;
                }

                $end = $this->matching($open);

                if ($this->tokens[$end][0] === null) {
                    break;
                }

                $calls[] = [
                    'setting' => $this->tokens[$name][1],
                    'start' => $this->tokens[$arrow][2],
                    'end' => $this->end($end),
                    'tail' => $this->end($end),
                    'value' => [$open + 1, $end - 1],
                ];
            }

            $chains[] = [$text, $i, $end, $calls];
        }

        return $chains;
    }

    /**
     * Returns the arrays of settings the file returns: the returned array, or each environment’s array if it’s a
     * multi-environment config.
     *
     * @return list<array{type: string, items: list<array<string, mixed>>, names: string[], dynamic: bool}>
     */
    private function settingsArrays(): array
    {
        $depth = 0;

        foreach ($this->tokens as $i => [$id]) {
            // Only the file’s own return statement, not one inside a function
            if (in_array($id, ['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true)) {
                $depth++;
            } elseif ($id === '}') {
                $depth--;
            }

            if ($id !== T_RETURN || $depth !== 0) {
                continue;
            }

            $array = $this->parseArray($this->next($i));

            if ($array === null) {
                return [];
            }

            if (! in_array('*', $array['names'], true)) {
                return [$array];
            }

            return array_values(array_filter(array_map(
                fn (array $item) => $this->parseArray($item['value'][0], $item['value'][1]),
                $array['items'],
            )));
        }

        return [];
    }

    /**
     * Parses the array literal that starts at a token, and ends at another one (if given).
     *
     * @return array{type: string, items: list<array<string, mixed>>, names: string[], dynamic: bool}|null
     */
    private function parseArray(int $start, ?int $last = null): ?array
    {
        $open = match (true) {
            $this->tokens[$start][0] === '[' => $start,
            $this->tokens[$start][0] === T_ARRAY && $this->tokens[$this->next($start)][0] === '(' => $this->next($start),
            default => null,
        };

        $close = $open === null ? null : $this->matching($open);

        if ($close === null || $this->tokens[$close][0] === null || ($last !== null && $close !== $last)) {
            return null;
        }

        $array = ['type' => 'array', 'items' => [], 'names' => [], 'dynamic' => false];
        $elementStart = $this->next($open);

        while ($elementStart < $close) {
            $arrow = null;
            $i = $elementStart;

            while ($i < $close && $this->tokens[$i][0] !== ',') {
                if ($this->tokens[$i][0] === T_DOUBLE_ARROW && $arrow === null) {
                    $arrow = $i;
                }

                $i = in_array($this->tokens[$i][0], self::OPENING_TOKENS, true) ? $this->matching($i) + 1 : $i + 1;
            }

            $valueEnd = $this->prev($i);

            if ($arrow === null) {
                $array['dynamic'] = $array['dynamic'] || $this->tokens[$elementStart][0] === T_ELLIPSIS;
            } elseif ($this->tokens[$elementStart][0] === T_CONSTANT_ENCAPSED_STRING && $this->next($elementStart) === $arrow) {
                $key = $this->tokens[$elementStart][1];
                $array['names'][] = substr($key, 1, -1);
                $array['items'][] = [
                    'setting' => substr($key, 1, -1),
                    'quote' => $key[0],
                    'start' => $this->tokens[$elementStart][2],
                    'end' => $this->end($valueEnd),
                    'tail' => $this->tokens[$i][0] === ',' ? $this->end($i) : $this->end($valueEnd),
                    'comma' => $this->tokens[$i][0] === ',' ? $this->tokens[$i][2] : null,
                    'prevComma' => $this->tokens[$this->prev($elementStart)][0] === ',' ? $this->tokens[$this->prev($elementStart)][2] : null,
                    'value' => [$this->next($arrow), $valueEnd],
                ];
            } else {
                $array['dynamic'] = true;
            }

            $elementStart = $i < $close ? $this->next($i) : $close;
        }

        return $array;
    }

    /**
     * Returns the source a literal value needs for the fluent method to set what the old setting did, `null` to keep
     * the value’s source as-is, or `false` if it can’t be converted.
     *
     * @param  array<string, mixed>  $item
     */
    private function value(array $item, string $newName): string|false|null
    {
        $type = array_key_first(array_filter(self::TYPES, fn (array $settings) => in_array($newName, $settings, true)));
        [$first, $last] = $item['value'];

        // Expressions are trusted, as are other types; `null` and strings are typecast differently
        if ($type === null || $first !== $last || ! in_array($this->tokens[$first][0], [T_CONSTANT_ENCAPSED_STRING, T_STRING], true)) {
            return null;
        }

        $token = $this->tokens[$first];

        if ($token[0] === T_STRING) {
            if (strtolower($token[1]) !== 'null') {
                return null;
            }

            return $type === 'bool' ? 'false' : false;
        }

        // Only simple strings, without escapes or interpolation
        if ($token[1][0] !== "'" || str_contains($token[1], '\\')) {
            return false;
        }

        $string = substr($token[1], 1, -1);
        $bool = $string === '' ? null : filter_var($string, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return match (true) {
            $type === 'bool' => $bool === null ? ($string === '' ? 'false' : false) : var_export($bool, true),
            in_array($type, ['int', 'int|false'], true) && preg_match('/^-?\d+$/', $string) === 1 => $string,
            $type === 'int|false' && $bool === false => 'false',
            default => false,
        };
    }

    /**
     * Returns where an item sits on its lines: its indentation, whether it’s alone on its lines, and the comments
     * that belong to it.
     *
     * @return array{indent: string, startsLine: bool, wholeLine: bool, lineStart: int, lineEnd: int, comments: string[], trailing: string}
     */
    private function layout(array $item): array
    {
        $lineStart = strrpos(substr($this->contents, 0, $item['start']), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;
        $before = substr($this->contents, $lineStart, $item['start'] - $lineStart);
        $startsLine = trim($before) === '';
        $endsLine = (bool) preg_match('/\G[ \t]*((?:\/\/|#(?!\[))[^\n]*)?(?:\n|$)/', $this->contents, $match, 0, $item['tail']);
        $wholeLine = $startsLine && $endsLine;
        $comments = [];

        // Comment lines right above an item that’s alone on its line describe it
        if ($wholeLine) {
            while ($lineStart > 0) {
                $prevStart = strrpos(substr($this->contents, 0, $lineStart - 1), "\n");
                $prevStart = $prevStart === false ? 0 : $prevStart + 1;
                $line = substr($this->contents, $prevStart, $lineStart - 1 - $prevStart);

                if (! preg_match('/^[ \t]*(?:\/\/|#(?!\[))/', $line)) {
                    break;
                }

                array_unshift($comments, trim($line));
                $lineStart = $prevStart;
            }
        }

        return [
            'indent' => $startsLine ? $before : '',
            'startsLine' => $startsLine,
            'wholeLine' => $wholeLine,
            'lineStart' => $lineStart,
            'lineEnd' => $wholeLine ? $item['tail'] + strlen($match[0]) : $item['tail'],
            'comments' => $comments,
            'trailing' => $wholeLine ? rtrim($match[1] ?? '') : '',
        ];
    }

    /**
     * Returns the edits that replace one item with the config object call, and remove the others.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array{0: int, 1: int, 2: string}>
     */
    private function groupEdits(string $group, array $items, string $type): array
    {
        // Put the config object where it can be laid out over several lines, if any of its settings can
        $anchor = array_key_first(array_filter($items, fn (array $item) => $item['wholeLine']))
            ?? array_key_first(array_filter($items, fn (array $item) => $item['startsLine']))
            ?? 0;
        $edits = [];

        foreach ($items as $index => $item) {
            if ($index !== $anchor) {
                $edits[] = $this->removal($item, $type);
            }
        }

        $item = $items[$anchor];
        $indent = $item['indent'];
        $unit = str_starts_with($indent, "\t") ? "\t" : '    ';
        $block = $item['startsLine'] && (
            count($items) > 1 ||
            str_contains($this->source(...$item['value']), "\n")
        );
        $head = $type === 'fluent'
            ? "->$group("
            : sprintf('%s%s%s => ', $item['quote'], $group, $item['quote']);
        $comma = $type === 'array' && $item['wholeLine'] && $item['comma'] !== null ? ',' : '';

        if (! $block) {
            $call = $head.$this->classNames[$group].'::create()';
            foreach ($items as $setting) {
                $call .= sprintf('->%s(%s)', $setting['name'], $setting['replacement'] ?? $this->source(...$setting['value']));
            }
            $call .= $type === 'fluent' ? ')' : '';

            if (! $item['wholeLine']) {
                $edits[] = [$item['start'], $item['end'], $call];

                return $edits;
            }

            $lines = array_map(fn (string $comment) => $indent.$comment, $item['comments']);
            $lines[] = $indent.$call.$comma.($item['trailing'] !== '' ? " {$item['trailing']}" : '');
            $edits[] = [$item['lineStart'], $item['lineEnd'], implode("\n", $lines)."\n"];

            return $edits;
        }

        $lines = [$head.$this->classNames[$group].'::create()'];
        foreach ($items as $i => $setting) {
            foreach ($setting['comments'] as $comment) {
                $lines[] = $indent.$unit.$comment;
            }

            $lines[] = sprintf('%s->%s(%s)%s%s',
                $indent.$unit,
                $setting['name'],
                $setting['replacement'] ?? $this->source($setting['value'][0], $setting['value'][1], $unit),
                $type === 'array' && $i === array_key_last($items) ? $comma : '',
                $setting['trailing'] !== '' ? " {$setting['trailing']}" : '',
            );
        }
        if ($type === 'fluent') {
            $lines[] = "$indent)";
        }

        $text = implode("\n", $lines);

        if ($item['wholeLine']) {
            $edits[] = [$item['lineStart'], $item['lineEnd'], $indent.$text."\n"];
        } else {
            $edits[] = [$item['start'], $item['end'], $text];
        }

        return $edits;
    }

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private function removal(array $item, string $type): array
    {
        if ($item['wholeLine']) {
            return [$item['lineStart'], $item['lineEnd'], ''];
        }

        if ($type === 'fluent') {
            // Take the spaces before an inline call with it
            $start = $item['startsLine'] ? $item['start'] : strlen(rtrim(substr($this->contents, 0, $item['start']), " \t"));

            return [$start, $item['end'], ''];
        }

        if ($item['comma'] !== null) {
            preg_match('/\G[ \t]*/', $this->contents, $match, 0, $item['tail']);

            return [$item['start'], $item['tail'] + strlen($match[0]), ''];
        }

        // The last element: take the comma before it instead
        return [$item['prevComma'], $item['end'], ''];
    }

    /**
     * Returns the source code of a token range, with the line breaks between tokens (not inside strings) indented further.
     */
    private function source(int $first, int $last, string $indent = ''): string
    {
        $source = '';

        for ($i = $first; $i <= $last; $i++) {
            [$id, $text] = $this->tokens[$i];
            $source .= $indent !== '' && $id === T_WHITESPACE ? str_replace("\n", "\n$indent", $text) : $text;
        }

        return $source;
    }

    /**
     * Returns the offset right after a token.
     */
    private function end(int $i): int
    {
        return $this->tokens[$i][2] + strlen($this->tokens[$i][1]);
    }

    private function next(int $i): int
    {
        do {
            $i++;
        } while (isset($this->tokens[$i + 1]) && in_array($this->tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true));

        return $i;
    }

    private function prev(int $i): int
    {
        do {
            $i--;
        } while ($i > 0 && in_array($this->tokens[$i][0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true));

        return max($i, 0);
    }

    /**
     * Returns the token that closes the bracket opened at a token, or the sentinel if it isn’t closed.
     */
    private function matching(int $open): int
    {
        $depth = 0;

        for ($i = $open; isset($this->tokens[$i + 1]); $i++) {
            $id = $this->tokens[$i][0];

            if (in_array($id, self::OPENING_TOKENS, true)) {
                $depth++;
            } elseif (in_array($id, [')', ']', '}'], true) && --$depth === 0) {
                return $i;
            }
        }

        return count($this->tokens) - 1;
    }
}
