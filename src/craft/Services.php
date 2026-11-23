<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\craft;

use Craft;
use craft\web\View;
use parallelogram\criticalcss\css\CriticalFiles;
use parallelogram\criticalcss\css\CssFiles;
use parallelogram\criticalcss\css\PageCss;
use parallelogram\criticalcss\models\Settings;

use function assert;

/**
 * Builds the page's CSS service from the plugin's settings and Craft's
 * aliases, cache, view and log.
 *
 * @internal
 */
final class Services
{
    public static function pageCss(Settings $settings): PageCss
    {
        $cache = Craft::$app->getCache();
        assert(null !== $cache, description: 'Craft always configures a cache component.');

        return new PageCss(
            $settings->criticalCss,
            new CssFiles(
                new CriticalFiles($cache),
                static fn(string $name): string => Craft::getAlias("{$settings->criticalPrefix}{$name}.css"),
                static fn(string $name): string => Craft::getAlias("{$settings->deferredBaseUrl}{$name}.css"),
            ),
            static function (string $css, string $key): void {
                $view = Craft::$app->getView();
                assert($view instanceof View, description: "Craft's view is always its web view.");
                $view->registerCss($css, [], $key);
            },
            static function (string $path): void {
                Craft::warning("Critical CSS file not found: {$path}", 'p-criticalcss');
            },
            Craft::$app->getConfig()->getGeneral()->devMode,
        );
    }
}
