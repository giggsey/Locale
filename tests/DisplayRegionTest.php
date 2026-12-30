<?php

declare(strict_types=1);

namespace Giggsey\Locale\Tests;

use Giggsey\Locale\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DisplayRegionTest extends TestCase
{
    #[DataProvider('dataDisplayRegions')]
    public function testGetDisplayRegion(string $locale, string $inLocale, string $expectedRegion): void
    {
        self::assertSame(
            $expectedRegion,
            Locale::getDisplayRegion($locale, $inLocale),
            "getDisplayRegion with $locale and $inLocale"
        );
    }

    /**
     * @see testGetDisplayRegion
     * @return array<array{string, string,string}>
     */
    public static function dataDisplayRegions(): array
    {
        return array_merge(
            self::dataForUnitedKingdom(),
            self::dataForGermany(),
            self::dataForTraditionalChinese(),
            self::dataForMissingEntries(),
            self::dataForInvalidRegions()
        );
    }
    /**
     * @return array<array{string, string,string}>
     */
    protected static function dataForUnitedKingdom(): array
    {
        return [
            ['en-GB', 'en-GB', 'United Kingdom'],
            ['en_GB', 'en-GB', 'United Kingdom'],
            ['en-GB', 'en_GB', 'United Kingdom'],
            ['en_GB', 'en_GB', 'United Kingdom'],
            ['fake-GB', 'en-GB', 'United Kingdom'],
            ['en-GB', 'en-US', 'United Kingdom'],
            ['en-GB', 'fr-FR', 'Royaume-Uni'],
            ['en-GB', 'fr-CH', 'Royaume-Uni'],
            ['en-GB', 'de-DE', 'Vereinigtes Königreich'],
            ['en-GB', 'de-CH', 'Vereinigtes Königreich'],
            ['en-GB', 'dz', 'ཡུ་ནཱའི་ཊེཌ་ ཀིང་ཌམ'],
            ['en-GB', 'ro', 'Regatul Unit'],
            ['en-GB', 'ru', 'Великобритания'],
            ['en-GB', 'ru-UA', 'Великобритания'],
            ['en-GB', 'zh', '英国'],
            ['en-GB', 'zh-Hans-HK', '英国'],
            ['en-GB', 'zh-Hant-HK', '英國'],
            ['EN-gb', 'EN-gb', 'United Kingdom'],
        ];
    }
    /**
     * @return array<array{string, string,string}>
     */
    protected static function dataForGermany(): array
    {
        return [
            ['-de', 'en-GB', 'Germany'],
            ['de-DE', 'en', 'Germany'],
            ['de-DE', 'en-GB', 'Germany'],
            ['de-DE', 'en-US', 'Germany'],
            ['de-DE', 'de', 'Deutschland'],
            ['de-DE', 'de-DE', 'Deutschland'],
            ['de-DE', 'ru', 'Германия'],
            ['de-DE', 'fr', 'Allemagne'],
        ];
    }

    /**
     * @return array<array{string, string,string}>
     */
    protected static function dataForTraditionalChinese(): array
    {
        return [
            ['en-GB', 'zh-TW', '英國'],
            ['en-GB', 'zh_TW', '英國'],
            ['en-GB', 'ZH-tw', '英國'],
            ['en-GB', 'zh-HK', '英國'],
            ['en-GB', 'zh-MO', '英國'],
            ['en-GB', 'zh-CN', '英国'],
            ['en-GB', 'zh-SG', '英国'],
            ['en-GB', 'zh-Hans-TW', '英国'],
            ['it-IT', 'zh-TW', '義大利'],
            ['it-IT', 'zh-HK', '意大利'],
            ['it-IT', 'zh-MO', '意大利'],
            ['it-IT', 'zh_TW.UTF-8', '義大利'],
            ['it-IT', 'zh_TW@radical', '義大利'],
            ['it-IT', 'zh-TW-u-co-stroke', '義大利'],
            ['it-IT', 'zh-HK-x-foo', '意大利'],
            ['en-GB', 'zh-HK-x-foo', '英國'],
            ['en-GB', 'zh_CN.UTF-8', '英国'],
            ['en-GB', 'zh.UTF-8', '英国'],
        ];
    }

    /**
     * @return array<array{string, string,string}>
     */
    protected static function dataForMissingEntries(): array
    {
        return [
            ['-rs', 'en', 'Serbia'],
            ['-rs', 'ee', ''], // PHP returns 'RS' here, which I think is wrong...
        ];
    }

    /**
     * @return array<array{string, string,string}>
     */
    protected static function dataForInvalidRegions(): array
    {
        return [
            ['fake-too', 'en', ''],
            ['en', 'en-GB', ''],
            ['en-GB', 'fake-GB', ''],
        ];
    }

    #[DataProvider('dataLanguageAliases')]
    public function testLanguageAliases(string $alias, string $locale): void
    {
        $expected = Locale::getAllCountriesForLocale($locale);

        self::assertSame($expected, Locale::getAllCountriesForLocale($alias));
        self::assertSame($expected['IT'], Locale::getDisplayRegion('it-IT', $alias));
    }

    /**
     * @see testLanguageAliases
     * @return array<array{string, string}>
     */
    public static function dataLanguageAliases(): array
    {
        return [
            // Old language codes
            ['iw', 'he'],
            ['iw_IL', 'he-IL'],
            ['IN', 'id'],
            ['ji', 'yi'],
            ['tl-PH', 'fil-PH'],
            ['mo-MD', 'ro-MD'],
            // Three-letter codes
            ['ger', 'de'],
            ['deu-CH', 'de-CH'],
            ['cmn-TW', 'zh-TW'],
            // The alias has two parts
            ['no-nyn', 'nn'],
            ['no-nyn-NO', 'nn-NO'],
            ['zh-cmn-Hant-HK', 'zh-Hant-HK'],
            // The replacement has a script or region
            ['sh', 'sr-Latn'],
            ['sh-BA', 'sr-Latn-BA'],
            ['sh-Cyrl-BA', 'sr-Cyrl-BA'],
            ['prs', 'fa-AF'],
            ['prs-AF', 'fa-AF'],
            ['prs-IR', 'fa-IR'],
        ];
    }

    public function testAliasDoesNotReplaceExistingLocale(): void
    {
        self::assertSame([], array_intersect_key(require __DIR__ . '/../data/_aliases.php', array_flip(Locale::getSupportedLocales())));
    }
}
