<?php

declare(strict_types=1);

namespace Giggsey\Locale\Tests;

use Giggsey\Locale\Locale;
use PHPUnit\Framework\TestCase;

class SupportedLocaleTest extends TestCase
{
    public function testGettingSupportedLocales(): void
    {
        $list = Locale::getSupportedLocales();

        self::assertIsArray($list);

        self::assertContains('en', $list);
        self::assertContains('zu', $list);
        self::assertContains('es', $list);
        self::assertContains('es-mx', $list);
    }

    public function testLongestSupportedLocale(): void
    {
        $parts = array_map(
            static fn(string $locale): int => count(explode('-', $locale)),
            Locale::getSupportedLocales()
        );

        // Locale::MAX_LOCALE_PARTS has to change if this does
        self::assertSame(3, max([0, ...$parts]));
    }

    public function testVeryLongLocaleIsFast(): void
    {
        $locale = 'en' . str_repeat('-a', 100000);
        $start = hrtime(true);

        self::assertSame('United Kingdom', Locale::getDisplayRegion('en-GB', $locale));
        self::assertSame('United Kingdom', Locale::getAllCountriesForLocale($locale)['GB']);

        // This takes a few milliseconds, or more than 10 seconds if every part is checked
        self::assertLessThan(2, (hrtime(true) - $start) / 1e9);
    }
}
