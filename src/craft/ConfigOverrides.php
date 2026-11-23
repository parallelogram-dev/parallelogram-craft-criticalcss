<?php

declare(strict_types=1);

namespace parallelogram\criticalcss\craft;

use Craft;
use parallelogram\criticalcss\models\Settings;

use function array_keys;
use function is_array;
use function is_string;
use function property_exists;

/**
 * Which settings `config/p-criticalcss.php` sets for this environment, so
 * the settings page can say so.
 *
 * @internal
 */
final class ConfigOverrides
{
    public const string FILE = 'config/p-criticalcss.php';

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return self::of(Craft::$app->getConfig()->getConfigFromFile('p-criticalcss'));
    }

    /**
     * @param mixed $config What the config file returned for this environment.
     *
     * @return list<string> The setting names in it.
     */
    public static function of(mixed $config): array
    {
        $names = [];

        foreach (is_array($config) ? array_keys($config) : [] as $name) {
            if (! is_string($name) || ! property_exists(Settings::class, $name)) {
                continue;
            }

            $names[] = $name;
        }

        return $names;
    }
}
