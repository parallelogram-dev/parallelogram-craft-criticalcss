<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\test\Trait;

use Craft;
use craft\web\View;
use parallelogram\criticalcss\Plugin;
use Throwable;
use yii\base\Exception;
use yii\db\Transaction;

use function assert;

/**
 * For tests that run inside the booted sandbox site: each test runs in a
 * database transaction that's rolled back, and gets the plugin's settings,
 * the view's registered CSS and its template mode back as they were.
 *
 * Call {@see setUpCraft()} from setUp() and {@see tearDownCraft()} from tearDown().
 *
 * @internal
 */
trait UsesCraftAppTrait
{
    private ?Transaction $craftTransaction = null;

    /**
     * @var array<array-key, mixed>
     */
    private array $originalCss = [];

    /**
     * @var array<array-key, mixed>
     */
    private array $originalSettings = [];

    private string $originalTemplateMode = View::TEMPLATE_MODE_SITE;

    protected static function view(): View
    {
        $view = Craft::$app->getView();
        assert($view instanceof View, description: "Craft's view is always its web view.");

        return $view;
    }

    /**
     * @throws Exception When the plugin isn't installed in the test site.
     */
    protected function plugin(): Plugin
    {
        return Plugin::getInstance() ?? throw new Exception(
            'Parallelogram Critical CSS is not installed in the test site.',
        );
    }

    /**
     * @throws Throwable
     */
    protected function setUpCraft(): void
    {
        $this->craftTransaction     = Craft::$app->getDb()->beginTransaction();
        $this->originalSettings     = $this->plugin()->getSettings()->toArray();
        $this->originalCss          = self::view()->css;
        $this->originalTemplateMode = self::view()->getTemplateMode();
    }

    /**
     * @throws Throwable
     */
    protected function tearDownCraft(): void
    {
        $this->craftTransaction?->rollBack();
        $this->plugin()->setSettings($this->originalSettings);
        self::view()->css = $this->originalCss;
        self::view()->setTemplateMode($this->originalTemplateMode);
        Craft::$app->controller = null;
    }
}
