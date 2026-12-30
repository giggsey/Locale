<?php

namespace Giggsey\Locale\Tests;

use Giggsey\Locale\Locale;
use PHPUnit\Framework\TestCase;

class SupportedLocaleTest extends TestCase
{
    public function testGettingSupportedLocales(): void
    {
        $list = Locale::getSupportedLocales();

        $this->assertIsArray($list);

        $this->assertContains('en', $list);
        $this->assertContains('zu', $list);
        $this->assertContains('es', $list);
        $this->assertContains('es-mx', $list);
    }

    public function testLongestSupportedLocale(): void
    {
        $parts = array_map(
            static function (string $locale): int {
                return count(explode('-', $locale));
            },
            Locale::getSupportedLocales()
        );

        // Locale::MAX_LOCALE_PARTS has to change if this does
        self::assertSame(3, max($parts));
    }

    public function testVeryLongLocaleIsFast(): void
    {
        $locale = 'en' . str_repeat('-a', 100000);
        $start = hrtime(true);

        self::assertSame('United Kingdom', Locale::getDisplayRegion('en-GB', $locale));

        // This takes a few milliseconds, or more than 10 seconds if every part is checked
        self::assertLessThan(2, (hrtime(true) - $start) / 1e9);
    }
}
