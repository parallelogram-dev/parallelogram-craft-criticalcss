<?php

declare(strict_types=1);

namespace parallelogram\criticalcss;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\services\Plugins;
use craft\web\View;
use Override;
use parallelogram\craftkit\craft\cp\CpUi;
use parallelogram\craftkit\craft\CraftVariables;
use parallelogram\criticalcss\craft\ConfigOverrides;
use parallelogram\criticalcss\craft\CriticalCssVariable;
use parallelogram\criticalcss\craft\Services;
use parallelogram\criticalcss\css\PageCss;
use parallelogram\criticalcss\models\Settings;
use parallelogram\criticalcss\twig\CriticalCssExtension;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use yii\base\Exception;

use function assert;

/**
 * Parallelogram Critical CSS: critical CSS in the head, full stylesheets
 * loaded without blocking, and CSS inlined into emails, with no
 * dependencies beyond Craft.
 *
 * @api
 *
 * @method Settings getSettings()
 */
final class Plugin extends BasePlugin
{
    /**
     * Style Inliner registers the same tags, and Twig refuses a tag twice.
     */
    public const string STYLE_INLINER = 'style-inliner';

    public bool $hasCpSettings = true;

    public string $schemaVersion = '0.1.0';

    private ?PageCss $page = null;

    private static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view, in console requests too.");

        return $view;
    }

    #[Override]
    public function init(): void
    {
        parent::init();

        CpUi::register($this);
        $this->registerTags(Craft::$app->getPlugins());
    }

    /**
     * The CSS the current page has used, built when a tag first needs it.
     */
    public function pageCss(): PageCss
    {
        return $this->page ??= Services::pageCss($this->getSettings());
    }

    /**
     * Adds the tags and `craft.criticalCss`, unless Style Inliner is still
     * enabled: it registers the same tags, and Twig refuses a tag twice, so
     * they're left to it until it's uninstalled.
     *
     * @return bool Whether the tags were added.
     */
    public function registerTags(Plugins $plugins): bool
    {
        if ($plugins->isPluginEnabled(self::STYLE_INLINER)) {
            Craft::warning(
                'Style Inliner is enabled, so Parallelogram Critical CSS leaves its tags to it. Uninstall Style Inliner to switch.',
                'p-criticalcss',
            );

            return false;
        }

        self::view()->registerTwigExtension(new CriticalCssExtension($this->pageCss(...)));
        CraftVariables::add('criticalCss', fn(): CriticalCssVariable => new CriticalCssVariable($this->pageCss(...)));
        CraftVariables::add('styleinliner', fn(): CriticalCssVariable => new CriticalCssVariable($this->pageCss(...)));

        return true;
    }

    #[Override]
    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }

    /**
     * @throws Exception
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError When the settings template is broken.
     */
    #[Override]
    protected function settingsHtml(): ?string
    {
        return self::view()
            ->renderTemplate('p-criticalcss/_settings', [
                'settings'   => $this->getSettings(),
                'overrides'  => ConfigOverrides::names(),
                'configFile' => ConfigOverrides::FILE,
            ]);
    }
}
