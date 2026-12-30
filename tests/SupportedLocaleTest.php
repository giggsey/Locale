<?php

namespace Giggsey\Locale\Tests;

use Giggsey\Locale\Locale;

class SupportedLocaleTest extends \PHPUnit_Framework_TestCase
{
    public function testGettingSupportedLocales()
    {
        $list = Locale::getSupportedLocales();

        $this->assertInternalType('array', $list);

        $this->assertContains('en', $list);
        $this->assertContains('zu', $list);
        $this->assertContains('es', $list);
        $this->assertContains('es-mx', $list);
    }

    public function testLongestSupportedLocale()
    {
        $parts = array_map(
            function ($locale) {
                return count(explode('-', $locale));
            },
            Locale::getSupportedLocales()
        );

        // Locale::MAX_LOCALE_PARTS has to change if this does
        $this->assertSame(3, max($parts));
    }

    public function testVeryLongLocaleIsFast()
    {
        $locale = 'en' . str_repeat('-a', 100000);
        $start = microtime(true);

        $this->assertSame('United Kingdom', Locale::getDisplayRegion('en-GB', $locale));

        // This takes a few milliseconds, or more than 10 seconds if every part is checked
        $this->assertLessThan(2, microtime(true) - $start);
    }
}
