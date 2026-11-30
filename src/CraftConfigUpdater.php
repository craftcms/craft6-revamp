<?php

namespace CraftCms\Revamp;

use ParseError;

/**
 * Updates Craft config files after they move into config/craft/.
 */
class CraftConfigUpdater
{
    /**
     * General config settings that no longer do anything in Craft 6, and log deprecations when set.
     * Only craftcms/yii2-adapter’s `craft\config\GeneralConfig` still accepts them.
     */
    const REMOVED_SETTINGS = [
        'omitScriptNameInUrls',
        'pathParam',
        'enableTwigSandbox',
        'asyncCsrfInputs',
        'csrfTokenName',
        'disableGraphqlTransformDirective',
        'enableBasicHttpAuth',
        'enableCsrfCookie',
        'maxCachedCloudImageSize',
        'previewIframeResizerOptions',
        'purgeStaleUserSessionDuration',
        'rasterizeSvgThumbs',
        'requireMatchingUserAgentForSession',
        'requireUserAgentAndIpForSession',
        'useFileLocks',
        'useIframeResizer',
        'usePathInfo',
    ];

    /**
     * General config settings that Craft 6 removed or moved into Laravel config, and where each one goes now.
     * These are only flagged, since their values need to move somewhere else.
     */
    const MOVED_SETTINGS = [
        'timezone' => 'the <options=bold>timezone</> key in config/app.php (the timezone in Settings → General still takes precedence)',
        'defaultCookieDomain' => 'the <options=bold>domain</> key in config/session.php, or the <options=bold>SESSION_DOMAIN</> environment variable',
        'blowfishHashCost' => '<options=bold>bcrypt.rounds</> in config/hashing.php, or the <options=bold>BCRYPT_ROUNDS</> environment variable',
        'phpSessionName' => 'the <options=bold>cookie</> key in config/session.php, or the <options=bold>SESSION_COOKIE</> environment variable',
        'systemMessageTemplate' => 'the HTML email template in Settings → Email',
        'elevatedSessionDuration' => '<options=bold>password_timeout</> in config/auth.php (the default is now 3 hours)',
        'testToEmailAddress' => '<options=bold>Mail::alwaysTo()</> in a service provider, or the <options=bold>log</> mailer',
        'devMode' => 'the <options=bold>APP_DEBUG</> environment variable',
        'securityKey' => 'the <options=bold>APP_KEY</> environment variable',
        'userSessionDuration' => '<options=bold>lifetime</> in config/session.php (in minutes), or the <options=bold>SESSION_LIFETIME</> environment variable',
        'useSecureCookies' => 'the <options=bold>secure</> key in config/session.php, or the <options=bold>SESSION_SECURE_COOKIE</> environment variable',
        'sameSiteCookieValue' => 'the <options=bold>same_site</> key in config/session.php, or the <options=bold>SESSION_SAME_SITE</> environment variable',
        'rememberedUserSessionDuration' => '<options=bold>guards.craft.remember</> in config/auth.php (in minutes)',
        'verificationCodeDuration' => '<options=bold>passwords.craft.expire</> in config/auth.php (in minutes)',
        'trustedHosts' => 'Laravel’s trusted proxies (<options=bold>$middleware->trustProxies()</> in bootstrap/app.php)',
        'ipHeaders' => 'Laravel’s trusted proxies (<options=bold>$middleware->trustProxies()</> in bootstrap/app.php)',
        'secureHeaders' => 'Laravel’s trusted proxies (<options=bold>$middleware->trustProxies()</> in bootstrap/app.php)',
        'secureProtocolHeaders' => 'Laravel’s trusted proxies (<options=bold>$middleware->trustProxies()</> in bootstrap/app.php)',
        'enableCsrfProtection' => '<options=bold>$middleware->preventRequestForgery(except: [...])</> in bootstrap/app.php to exclude routes from CSRF protection',
        'isSystemLive' => 'Laravel maintenance mode (<options=bold>artisan down</> and <options=bold>artisan up</>)',
        'generateTransformsBeforePageLoad' => '<options=bold>generate_transforms_before_page_load</> in the <options=bold>asset_transformer</> config of each disk in config/filesystems.php',
        'errorTemplatePrefix' => 'an <options=bold>errors/</> folder in your templates, such as errors/404.twig',
        'allowedGraphqlOrigins' => 'the <options=bold>paths</> and <options=bold>allowed_origins</> keys in config/cors.php',
        'permissionsPolicyHeader' => 'a middleware that adds the <options=bold>Permissions-Policy</> header',
        'allowSimilarTags' => 'entries, since tags are deprecated (convert tag groups with <options=bold>php craft entrify/tags</> on Craft 5)',
    ];

    /**
     * General config settings that still work, but only through craftcms/yii2-adapter, and what each one affects.
     * These are only flagged, since the project may still rely on them.
     */
    const ADAPTER_SETTINGS = [
        'resourceBasePath' => 'control panel resources published through craftcms/yii2-adapter',
        'resourceBaseUrl' => 'control panel resources published through craftcms/yii2-adapter',
        'buildId' => 'asset bundles published through craftcms/yii2-adapter',
        'defaultFileMode' => 'files written through craftcms/yii2-adapter. Set <options=bold>permissions</> in a local disk’s config in config/filesystems.php for the rest',
        'sendContentLengthHeader' => 'template responses rendered through craftcms/yii2-adapter',
    ];

    /**
     * Matches the expressions that used to point at the project root, with an optional `'/path'` suffix.
     */
    private const BASE_PATH_PATTERN = <<<'REGEX'
/(?:dirname\(\s*__DIR__\s*\)|\bCRAFT_BASE_PATH\b)(?:\s*\.\s*(['"])(\/[^'"$\\]*)\1)?|__DIR__\s*\.\s*(['"])\/\.\.(\/[^'"$\\]*)?\3/
REGEX;

    /**
     * Path expressions this class can’t rewrite safely.
     */
    private const UNRESOLVED_PATH_PATTERN = '/dirname\(\s*(?:dirname\(\s*)?__DIR__\s*[,)]|\bCRAFT_(?:BASE|VENDOR)_PATH\b|__DIR__\s*\.\s*[\'"]\/\.\./';

    /**
     * @param  string  $oldPublicPath  The web root folder name before the upgrade (e.g. `web`)
     * @param  string  $publicPath  The web root folder name after the upgrade (e.g. `public`)
     */
    public function __construct(
        private string $oldPublicPath,
        private string $publicPath,
    ) {}

    /**
     * Rewrites paths that were relative to the project root, which now resolve inside config/.
     *
     * @return array{0: string, 1: int} The updated contents and the number of rewritten paths
     */
    public function rewritePaths(string $contents): array
    {
        // Paths above the project root: `dirname(__DIR__, 2)` and `dirname(dirname(__DIR__))` become `dirname(base_path())`
        $contents = preg_replace_callback(
            '/dirname\(\s*__DIR__\s*,\s*(\d+)\s*\)|dirname\(\s*dirname\(\s*__DIR__\s*\)\s*\)/',
            function (array $match) {
                $levels = ($match[1] ?? '') !== '' ? (int) $match[1] - 1 : 1;

                return match (true) {
                    $levels < 1 => 'base_path()',
                    $levels === 1 => 'dirname(base_path())',
                    default => "dirname(base_path(), $levels)",
                };
            },
            $contents,
            -1,
            $count,
        );

        $contents = preg_replace_callback(self::BASE_PATH_PATTERN, function (array $match) {
            // Unmatched groups come back as empty strings, so `??` can't pick between the alternatives
            return $this->pathExpression(($match[2] ?? '') !== '' ? $match[2] : ($match[4] ?? ''));
        }, $contents, -1, $baseCount);

        return [$contents, $count + $baseCount];
    }

    /**
     * Removes settings that were removed in Craft 6, in both the fluent `->setting()` and the `'setting' => value` forms.
     *
     * @return array{0: string, 1: string[]} The updated contents and the removed settings
     */
    public function removeSettings(string $contents): array
    {
        $removed = [];
        $args = '\((?:[^()]|\([^()]*\))*\)';
        $comment = '(?:[ \t]*\/\/[^\n]*\n)?';

        foreach (self::REMOVED_SETTINGS as $setting) {
            $patterns = [
                // `->setting(...)` on its own line, along with the comment line right above it
                "/^$comment\h*->$setting\h*$args\h*(?:\/\/[^\n]*)?\n/m" => '',
                // `->setting(...);` ending the chain on its own line
                "/^$comment(\h*)->$setting\h*$args\h*;/m" => '$1;',
                // `->setting(...)` starting a line the chain continues on, keeping the line's indentation
                "/^$comment(\\h*)->$setting\\h*$args\\h*(?=->)/m" => '$1',
                // `->setting(...)` chained inline
                "/\h*->$setting\h*$args/" => '',
                // `'setting' => value,` on its own line, along with the comment line right above it
                "/^$comment\h*(['\"])$setting\\1\h*=>\h*(?:[^,()\[\]\n]|\([^()\n]*\))*,?\h*(?:\/\/[^\n]*)?\n/m" => '',
            ];

            foreach ($patterns as $pattern => $replacement) {
                $contents = preg_replace($pattern, $replacement, $contents, -1, $count);

                if ($count > 0 && ! in_array($setting, $removed)) {
                    $removed[] = $setting;
                }
            }
        }

        return [$contents, $removed];
    }

    /**
     * Returns the removed settings that are still referenced, because they used syntax that couldn’t be removed safely.
     *
     * @return string[]
     */
    public function remainingSettings(string $contents): array
    {
        $code = self::stripComments($contents);

        return array_values(array_filter(
            self::REMOVED_SETTINGS,
            fn (string $setting) => preg_match("/\b$setting\b/", $code),
        ));
    }

    /**
     * Returns the settings Craft 6 moved into Laravel config that are set in the contents, in either
     * the fluent `->setting()` or the `'setting' => value` form.
     *
     * @return string[]
     */
    public function movedSettings(string $contents): array
    {
        return $this->setSettings(array_keys(self::MOVED_SETTINGS), $contents);
    }

    /**
     * Returns the settings that only work through craftcms/yii2-adapter that are set in the contents.
     *
     * @return string[]
     */
    public function adapterSettings(string $contents): array
    {
        return $this->setSettings(array_keys(self::ADAPTER_SETTINGS), $contents);
    }

    /**
     * Returns whether the contents still contain paths that need to be updated by hand.
     */
    public function hasUnresolvedPaths(string $contents): bool
    {
        $code = self::stripComments($contents);

        if (preg_match(self::UNRESOLVED_PATH_PATTERN, $code)) {
            return true;
        }

        if ($this->oldPublicPath === $this->publicPath) {
            return false;
        }

        // Look for string literals that still reference the old web root, like `'/web/uploads'`
        // (but not aliases like `'@web/uploads'`).
        $folder = preg_quote($this->oldPublicPath, '/');
        foreach (token_get_all($code) as $token) {
            if (
                is_array($token) &&
                $token[0] === T_CONSTANT_ENCAPSED_STRING &&
                ! str_starts_with(substr($token[1], 1), '@') &&
                preg_match("/(?:^['\"]|\/)$folder(?:\/|['\"]$)/", $token[1])
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns whether the contents parse on the PHP version this tool runs on.
     */
    public static function isValidPhp(string $contents): bool
    {
        try {
            token_get_all($contents, TOKEN_PARSE);
        } catch (ParseError) {
            return false;
        }

        return true;
    }

    /**
     * Returns the settings that are set in the contents, in either the fluent `->setting()` or the `'setting' => value` form.
     *
     * @param  string[]  $settings
     * @return string[]
     */
    private function setSettings(array $settings, string $contents): array
    {
        $code = self::stripComments($contents);

        return array_values(array_filter(
            $settings,
            fn (string $setting) => preg_match("/->\\s*$setting\\s*\\(|(['\"])$setting\\1\\s*=>/", $code),
        ));
    }

    public static function stripComments(string $contents): string
    {
        $code = '';

        foreach (token_get_all($contents) as $token) {
            if (is_array($token)) {
                if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT])) {
                    continue;
                }

                $code .= $token[1];
            } else {
                $code .= $token;
            }
        }

        return $code;
    }

    /**
     * @param  string  $path  The path relative to the project root, starting with a slash (or empty)
     */
    private function pathExpression(string $path): string
    {
        if (preg_match('/^\/'.preg_quote($this->oldPublicPath, '/').'(\/.*)?$/', $path, $match)) {
            return $this->call('public_path', $match[1] ?? '');
        }

        return $this->call('base_path', $path);
    }

    private function call(string $function, string $path): string
    {
        $path = preg_replace('/^\//', '', $path);

        return sprintf('%s(%s)', $function, $path === '' ? '' : var_export($path, true));
    }
}
