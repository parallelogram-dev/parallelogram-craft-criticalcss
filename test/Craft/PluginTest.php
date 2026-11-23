<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Craft;

use Craft;
use craft\controllers\PluginsController;
use craft\services\Plugins;
use craft\web\Response;
use craft\web\TemplateResponseBehavior;
use craft\web\View;
use Override;
use parallelogram\criticalcss\craft\ConfigOverrides;
use parallelogram\criticalcss\craft\Services;
use parallelogram\criticalcss\models\Settings;
use parallelogram\criticalcss\Plugin;
use parallelogram\criticalcss\test\Trait\UsesCraftAppTrait;
use parallelogram\criticalcss\test\Trait\UsesCssFolderTrait;
use parallelogram\criticalcss\twig\CriticalCssExtension;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function str_contains;

/**
 * The plugin in the sandbox site: its tags and variables, the page's CSS
 * through Craft's view, and its settings.
 *
 * @internal
 */
#[CoversClass(Plugin::class)]
#[CoversClass(Services::class)]
#[CoversClass(Settings::class)]
#[CoversClass(ConfigOverrides::class)]
#[Group('integration')]
#[Group('craft')]
final class PluginTest extends TestCase
{
    use UsesCraftAppTrait;
    use UsesCssFolderTrait;

    private static function webResponse(mixed $response): Response
    {
        return $response instanceof Response ? $response : static::fail('Not a web response.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsItsTagsToTwig(): void
    {
        static::assertTrue(self::view()->getTwig()->hasExtension(CriticalCssExtension::class));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsOnePageCssForTheRequest(): void
    {
        static::assertSame($this->plugin()->pageCss(), $this->plugin()->pageCss());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesItsTagsToStyleInlinerWhileItsEnabled(): void
    {
        $plugins = $this->createStub(Plugins::class);
        $plugins->method('isPluginEnabled')->willReturn(true);

        static::assertFalse($this->plugin()->registerTags($plugins));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function logsAMissingFile(): void
    {
        $page = Services::pageCss(new Settings(['criticalPrefix' => "{$this->cssFolder}/"]));

        static::assertSame(
            Craft::$app->getConfig()->getGeneral()->devMode,
            str_contains($page->critical('gone'), 'not found'),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function needsWhereFilesAre(): void
    {
        static::assertSame(
            [true, false],
            [(new Settings())->validate(), (new Settings(['criticalPrefix' => ' ']))->validate()],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function putsCriticalCssInTheViewsHead(): void
    {
        $this->writeCss('inline', css: 'p{color:red}');
        Services::pageCss(new Settings(['criticalPrefix' => "{$this->cssFolder}/"]))->critical('inline');

        static::assertSame('<style>p{color:red}</style>', self::view()->css['p-criticalcss:inline'] ?? null);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersItsSettings(): void
    {
        self::view()->setTemplateMode(View::TEMPLATE_MODE_CP);
        /** @mago-expect analysis:invalid-property-assignment-value Craft's app is typed as either app; this is the web one. */
        Craft::$app->controller = new PluginsController('plugins', Craft::$app);

        $behavior = self::webResponse($this->plugin()->getSettingsResponse())
            ->getBehavior(TemplateResponseBehavior::NAME);
        $html = $behavior instanceof TemplateResponseBehavior
            ? (string) ($behavior->variables['settingsHtml'] ?? '')
            : '';

        static::assertSame(
            [true, true],
            [
                str_contains($html, 'Where CSS files are'),
                str_contains($html, 'Where full stylesheets load from'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function rendersItsTagsAndVariablesInTemplates(): void
    {
        $html = self::view()
            ->renderString(
                "{% deferredcss 'plugin-test-app' %}{{ craft.criticalCss.print('plugin-test-none') }}{{ craft.styleinliner.printcriticalcss('plugin-test-none') }}",
            );

        static::assertStringContainsString('plugin-test-app.css', $html);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function startsUp(): void
    {
        $original = Plugin::getInstance();

        try {
            $fresh = new Plugin('p-criticalcss', Craft::$app);
        } finally {
            Plugin::setInstance($original);
        }

        static::assertTrue($fresh->getSettings()->criticalCss);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setUpCssFolder();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCssFolder();
        $this->tearDownCraft();
    }
}
