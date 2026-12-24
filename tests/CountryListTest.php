<?php

declare(strict_types=1);

namespace Giggsey\Locale\Tests;

use Giggsey\Locale\Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CountryListTest extends TestCase
{
    public function testCountryListForEn(): void
    {
        $countryList = Locale::getAllCountriesForLocale('en');

        self::assertIsArray($countryList);

        self::assertArrayHasKey('GB', $countryList);
        self::assertSame('United Kingdom', $countryList['GB']);
    }

    public function testCountryListInheriting(): void
    {
        $countryList = Locale::getAllCountriesForLocale('es-bz');

        self::assertIsArray($countryList);

        self::assertArrayHasKey('TA', $countryList);
        self::assertSame('Tristán de Acuña', $countryList['TA']);

        self::assertArrayHasKey('GB', $countryList);
        self::assertSame('Reino Unido', $countryList['GB']);
    }

    public function testCountryListIsSortedByCountryCode(): void
    {
        // es-bz has its own names, and gets the rest from es
        $countryCodes = array_keys(Locale::getAllCountriesForLocale('es-bz'));
        $sorted = $countryCodes;
        sort($sorted);

        self::assertSame($sorted, $countryCodes);
    }

    public function testCountryListForInvalidLocale(): void
    {
        $this->expectException('RuntimeException');
        $this->expectExceptionMessage('Locale is not supported');
        Locale::getAllCountriesForLocale('fake');
    }

    #[DataProvider('dataLocaleNames')]
    public function testCountryListForLocaleName(string $locale, string $expectedName): void
    {
        self::assertSame($expectedName, Locale::getAllCountriesForLocale($locale)['GB']);
    }

    /**
     * @see testCountryListForLocaleName
     * @return array<array{string, string}>
     */
    public static function dataLocaleNames(): array
    {
        return [
            // Any case or separator
            ['en-gb', 'United Kingdom'],
            ['en-GB', 'United Kingdom'],
            ['en_GB', 'United Kingdom'],
            ['EN', 'United Kingdom'],
            // No data of their own, so they use their parent
            ['de-DE', 'Vereinigtes Königreich'],
            ['fr-CH', 'Royaume-Uni'],
            ['zh-CN', '英国'],
            // Traditional Chinese
            ['zh-Hant', '英國'],
            ['zh-TW', '英國'],
            ['zh_HK', '英國'],
        ];
    }
}
