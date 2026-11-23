<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\models;

use craft\base\Model;
use Override;

/**
 * The plugin's settings. The first two keep Style Inliner's names, so its
 * `config/style-inliner.php` settings carry straight over.
 *
 * @api
 */
final class Settings extends Model
{
    /**
     * Whether `{% criticalcss %}` outputs anything; off, `{% deferredcss %}`
     * loads stylesheets the ordinary, blocking way.
     */
    public bool $criticalCss = true;

    /**
     * Where CSS file names start, as an alias or path; `.css` is added.
     */
    public string $criticalPrefix = '@webroot/';

    /**
     * Where `{% deferredcss %}` URLs start, as an alias or URL.
     */
    public string $deferredBaseUrl = '@web/';

    /**
     * @return array<int, array<array-key, mixed>>
     */
    #[Override]
    protected function defineRules(): array
    {
        return [
            [['criticalCss'], 'boolean'],
            [['criticalPrefix', 'deferredBaseUrl'], 'trim'],
            [['criticalPrefix', 'deferredBaseUrl'], 'required'],
        ];
    }
}
