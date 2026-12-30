<?php

declare(strict_types=1);

namespace Giggsey\Locale\Build;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\VarExporter\VarExporter;

class DataBuilder
{
    protected const GENERATION_HEADER = <<<EOT
        /**
         * Locale data file
         * This file has been @generated from Locale data
         * Do not modify or use this file directly!
         * @internal
         */

        EOT;

    /**
     * Ignore these locales
     */
    private const IGNORED_LOCALES = [
        'en-US-POSIX',
        'en-001',
        'en-150',
        'es-419',
    ];

    /**
     * Ignore these regions
     */
    private const IGNORED_REGIONS = [
        'ZZ', // Unknown region
        'QO', // Outlying Ocean Region
        'EU', // European Union
        'AN', // Antilles (no longer exists)
        'BV', // Bouvet Island (Uninhabited)
        'HM', // Heard & McDonald Islands (Uninhabited)
        'CP', // Clipperton Island (uninhabited)
        'EZ', // Eurozone
        'UN', // United Nations
        'XA', // Pseudo-Accents
        'XB', // Pseudo-Bidi
    ];

    /**
     * @param string $version Version of the CLDR data
     * @param string $inputDir Input directory to load CLDR data from
     * @param string $aliasFile CLDR's aliases.json file
     * @param string $outputDir Output directory to write data
     */
    public function generate(string $version, string $inputDir, string $aliasFile, string $outputDir, OutputInterface $output): void
    {
        // Check Directories exist
        $this->checkDirectories($inputDir, $outputDir);

        // Load Locales from source directory
        $localeList = $this->loadLocales($inputDir);

        // Load list of Territories
        $countries = $this->loadTerritories($inputDir, $localeList);

        $aliases = $this->loadAliases($aliasFile);

        $progress = new ProgressBar($output, count($countries));

        // Write each file
        $writtenCountries = [];

        foreach ($countries as $locale => $countryData) {
            /*
             * Compress file (if possible)
             *
             *  - Split up the locale into the sections
             *  - Loop through each row in $countryData
             *  - If the record exists, and is the same as a higher level, remove from this level
             */

            $fallbackParts = explode('-', str_replace('_', '-', $locale));
            if (count($fallbackParts) > 1) {
                array_pop($fallbackParts);

                $newLocale = implode('-', $fallbackParts);

                if (array_key_exists($newLocale, $countries)) {
                    foreach ($countryData as $key => $value) {
                        if (array_key_exists($key, $countries[$newLocale]) && $countries[$newLocale][$key] === $value) {
                            unset($countryData[$key]);
                        }
                    }
                }
            }

            if (count($countryData) === 0) {
                // Skip empty countries
                continue;
            }

            $this->writeTerritoryFile($outputDir, $locale, $countryData);

            $writtenCountries[strtolower($locale)] = '';

            $progress->advance();
        }

        ksort($writtenCountries);

        $this->writeMappingFile($outputDir, $writtenCountries);

        $this->writeAliasFile($outputDir, $this->filterAliases($aliases, $writtenCountries));

        $this->writeVersionFile($outputDir, $version);

        $progress->finish();
    }

    /**
     * Check and create directories
     *
     * @codeCoverageIgnore
     */
    private function checkDirectories(string $inputDir, string $outputDir): void
    {
        if (!is_dir($inputDir)) {
            throw new InvalidArgumentException(sprintf('Unable to find input directory: %s', $inputDir));
        }

        // Try to create output directory
        if (!is_dir($outputDir) && !mkdir($outputDir) && !is_dir($outputDir)) {
            throw new RuntimeException(sprintf('Unable to create output directory: %s', $outputDir));
        }
    }

    /**
     * @return string[] List of Locales
     */
    private function loadLocales(string $inputDir): array
    {
        $localeList = [];

        foreach (scandir($inputDir) as $item) {
            if (!str_starts_with($item, '.') && is_dir($inputDir . $item)) {
                if (in_array($item, self::IGNORED_LOCALES, true)) {
                    // Skip over any ignored locales
                    continue;
                }

                $localeList[] = $item;
            }
        }

        return $localeList;
    }

    /**
     * @param string[] $localeList
     * @return array<string,array<string,string>>
 */
    protected function loadTerritories(string $inputDir, array $localeList): array
    {
        $countries = [];

        foreach ($localeList as $locale) {
            $path = $inputDir . $locale . '/territories.json';

            if (!file_exists($path)) {
                // Skip this locale
                continue;
            }

            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
            $territoryList = $data['main'][$locale]['localeDisplayNames']['territories'];

            $countries[$locale] = [];

            foreach ($territoryList as $territory => $name) {
                if (is_numeric($territory)) {
                    // Ignore numeric values (continents, and other special regions)
                    continue;
                }

                if (stripos($territory, '-alt-') !== false) {
                    // Ignore alternative names
                    continue;
                }

                if (in_array($territory, self::IGNORED_REGIONS, true)) {
                    // Ignore certain regions
                    continue;
                }

                if ($territory === $name) {
                    // Ignore the data if it's the same as the territory name
                    continue;
                }

                $countries[$locale][$territory] = $name;
            }
        }

        return $countries;
    }

    /**
     * Load the language aliases (e.g. iw => he)
     *
     * @return array<string,string> Lower case alias => lower case replacement
     */
    private function loadAliases(string $aliasFile): array
    {
        $data = json_decode((string) file_get_contents($aliasFile), true, flags: JSON_THROW_ON_ERROR);

        $aliases = [];

        foreach ($data['supplemental']['metadata']['alias']['languageAlias'] as $alias => $details) {
            $aliases[strtolower((string) $alias)] = strtolower($details['_replacement']);
        }

        return $aliases;
    }

    /**
     * Only keep the aliases that are needed to find a data file
     *
     * @param array<string,string> $aliases
     * @param array<string,string> $writtenCountries
     * @return array<string,string>
     */
    private function filterAliases(array $aliases, array $writtenCountries): array
    {
        $filtered = [];

        foreach ($aliases as $alias => $replacement) {
            if (array_key_exists($alias, $writtenCountries)) {
                // There is data for the alias itself
                continue;
            }

            if (!array_key_exists(explode('-', $replacement)[0], $writtenCountries)) {
                // There is no data for the replacement
                continue;
            }

            if (substr_count($alias, '-') > 1) {
                // Locale only looks up the first two parts. The longer aliases also have a shorter one (e.g. zh-cmn-Hant)
                continue;
            }

            $filtered[$alias] = $replacement;
        }

        ksort($filtered);

        return $filtered;
    }

    /**
     * @param array<string,string> $data
     */
    private function writeTerritoryFile(string $outputDir, string $locale, array $data): void
    {
        $phpSource = '<?php'
            . PHP_EOL
            . static::GENERATION_HEADER
            . 'return ' . VarExporter::export($data) . ';'
            . PHP_EOL;

        file_put_contents($outputDir . strtolower($locale) . '.php', $phpSource);
    }

    /**
     * @param string[] $countryList
     */
    private function writeMappingFile(string $outputDir, array $countryList): void
    {
        $phpSource = '<?php'
            . PHP_EOL
            . static::GENERATION_HEADER
            . 'return ' . VarExporter::export($countryList) . ';'
            . PHP_EOL;

        file_put_contents($outputDir . '_list.php', $phpSource);
    }

    /**
     * @param array<string,string> $aliases
     */
    private function writeAliasFile(string $outputDir, array $aliases): void
    {
        $phpSource = '<?php'
            . PHP_EOL
            . static::GENERATION_HEADER
            . 'return ' . VarExporter::export($aliases) . ';'
            . PHP_EOL;

        file_put_contents($outputDir . '_aliases.php', $phpSource);
    }

    private function writeVersionFile(string $outputDir, string $version): void
    {
        $phpSource = '<?php'
            . PHP_EOL
            . static::GENERATION_HEADER
            . 'return ' . VarExporter::export($version) . ';'
            . PHP_EOL;

        file_put_contents($outputDir . '_version.php', $phpSource);
    }
}
