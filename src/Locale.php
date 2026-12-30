<?php

declare(strict_types=1);

namespace Giggsey\Locale;

use RuntimeException;

class Locale
{
    /**
     * The most parts that a locale in the data has (e.g. zh-Hant-HK)
     */
    private const MAX_LOCALE_PARTS = 3;

    /**
     * Chinese locales that use the Traditional script. CLDR has them only with their script (e.g. zh-Hant-TW)
     */
    private const TRADITIONAL_CHINESE_LOCALES = [
        'zh-hk' => 'zh-hant-hk',
        'zh-mo' => 'zh-hant-mo',
        'zh-tw' => 'zh-hant-tw',
    ];

    protected static string $dataDir = '../data/';

    /**
     * Gets the primary language for the input locale
     *
     * @param string $locale Input locale (e.g. en-GB)
     * @return string Primary Language (e.g. en)
     */
    public static function getPrimaryLanguage(string $locale): string
    {
        // Remove any charset or modifier (e.g. en.UTF-8 or de@euro)
        $locale = substr($locale, 0, strcspn($locale, '.@'));
        $parts = explode('-', str_replace('_', '-', $locale));

        return strtolower($parts[0]);
    }

    /**
     * Get the region for the input locale
     *
     * @param string $locale Input locale (e.g. de-CH-1991)
     * @return string Region (e.g. CH)
     */
    public static function getRegion(string $locale): string
    {
        // Remove any charset or modifier (e.g. en_GB.UTF-8 or de_DE@euro)
        $locale = substr($locale, 0, strcspn($locale, '.@'));
        $parts = explode('-', strtoupper(str_replace('_', '-', $locale)));

        // The first part is always the language
        array_shift($parts);

        foreach ($parts as $part) {
            if (strlen($part) === 1) {
                // Start of an extension or private use section, which can't contain the region
                break;
            }

            if (preg_match('/^(?:[A-Z]{2}|[0-9]{3})$/D', $part) === 1) {
                return $part;
            }
        }

        return in_array('POSIX', $parts, true) ? 'US' : '';
    }

    /**
     * Get the localised display name for the region of the input locale
     *
     * @param string $locale The locale to return a display region for
     * @param string $inLocale Format locale to display the region name
     * @return string Display name for the region, or an empty string if no result could be found
     */
    public static function getDisplayRegion(string $locale, string $inLocale): string
    {
        $dataDir = __DIR__ . DIRECTORY_SEPARATOR . static::$dataDir;

        // Convert $locale into a region
        $region = static::getRegion($locale);

        $regionList = require $dataDir . '_list.php';

        $filesToSearch = self::getFilesToSearch($inLocale, $regionList);

        /*
         * Load data files, and load the region (if it exists) from it
         */

        foreach ($filesToSearch as $fileToSearch) {
            // Load data file
            $data = require $dataDir . $fileToSearch . '.php';

            if (isset($data[$region])) {
                return $data[$region];
            }
        }

        return '';
    }

    public static function getVersion(): string
    {
        $file = __DIR__ . DIRECTORY_SEPARATOR . static::$dataDir . '_version.php';

        return require $file;
    }

    /**
     * Return a list of all the supported locales
     *
     * @return string[]
     */
    public static function getSupportedLocales(): array
    {
        $dataDir = __DIR__ . DIRECTORY_SEPARATOR . static::$dataDir;
        /** @var array<string,string> $regionList */
        $regionList = require $dataDir . '_list.php';

        return array_keys($regionList);
    }

    /**
     * Load a list of all countries supported by a particular Locale
     *
     * @return string[] Associative array of Country Code => Country Name
     * @throws RuntimeException If there is no data for the locale or its parents
     */
    public static function getAllCountriesForLocale(string $locale): array
    {
        $dataDir = __DIR__ . DIRECTORY_SEPARATOR . static::$dataDir;
        $regionList = require $dataDir . '_list.php';

        $filesToSearch = self::getFilesToSearch($locale, $regionList);

        if ($filesToSearch === []) {
            throw new RuntimeException('Locale is not supported');
        }

        /*
         * Load data files, and load the region (if it exists) from it
         */

        $returnData = [];

        foreach ($filesToSearch as $fileToSearch) {
            // Load data file
            $data = require $dataDir . $fileToSearch . '.php';

            $returnData += $data;
        }

        ksort($returnData);

        return $returnData;
    }

    /**
     * Find the data files for a locale, most specific first
     *
     * E.g zh-Hans-HK will look for zh-Hans-HK, zh-Hans, then finally zh
     * and zh-TW will look for zh-Hant-TW, zh-Hant, then finally zh
     *
     * @param array<string,string> $regionList
     * @return string[]
     */
    private static function getFilesToSearch(string $locale, array $regionList): array
    {
        // Remove any charset or modifier (e.g. zh_TW.UTF-8)
        $locale = substr($locale, 0, strcspn($locale, '.@'));
        $fallbackParts = self::replaceAlias(explode('-', strtolower(str_replace('_', '-', $locale))));

        // There can be more parts after the region (e.g. zh-TW-u-co-stroke)
        $languageAndRegion = implode('-', array_slice($fallbackParts, 0, 2));
        if (isset(self::TRADITIONAL_CHINESE_LOCALES[$languageAndRegion])) {
            $fallbackParts = explode('-', self::TRADITIONAL_CHINESE_LOCALES[$languageAndRegion]);
        }

        $filesToSearch = [];

        // Checking every part of a very long locale would take a lot of CPU time
        $fallbackParts = array_slice($fallbackParts, 0, self::MAX_LOCALE_PARTS);

        while ($fallbackParts !== []) {
            $searchLocale = implode('-', $fallbackParts);

            if (isset($regionList[$searchLocale])) {
                $filesToSearch[] = $searchLocale;
            }

            array_pop($fallbackParts);
        }

        return $filesToSearch;
    }

    /**
     * Replace a language that CLDR has under another code (e.g. iw-IL becomes he-IL)
     *
     * @param string[] $parts Lower case parts of the locale
     * @return string[]
     */
    private static function replaceAlias(array $parts): array
    {
        /** @var array<string,string> $aliases */
        $aliases = require __DIR__ . DIRECTORY_SEPARATOR . static::$dataDir . '_aliases.php';

        // Some aliases have two parts (e.g. no-nyn)
        foreach ([implode('-', array_slice($parts, 0, 2)), $parts[0]] as $alias) {
            if (!isset($aliases[$alias])) {
                continue;
            }

            $replacement = explode('-', $aliases[$alias]);
            $otherParts = array_slice($parts, substr_count($alias, '-') + 1);

            // The locale's own script or region is used over the alias's one (e.g. sh is sr-Latn, but sh-Cyrl is sr-Cyrl)
            if (count($replacement) > 1 && $otherParts !== [] && strlen($otherParts[0]) >= strlen(end($replacement))) {
                array_pop($replacement);
            }

            return array_merge($replacement, $otherParts);
        }

        return $parts;
    }
}
