<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_formats_whole_rubles_without_kopecks(): void
    {
        $this->assertSame("131\u{00A0}786\u{00A0}₽", Money::format(13178600));
    }

    public function test_it_shows_kopecks_only_when_present(): void
    {
        $this->assertSame("23\u{00A0}660,50\u{00A0}₽", Money::format(2366050));
        $this->assertSame("0,05\u{00A0}₽", Money::format(5));
    }

    public function test_it_returns_dash_for_null(): void
    {
        $this->assertSame('—', Money::format(null));
    }

    public function test_it_parses_rubles_to_kopecks_without_floats(): void
    {
        $this->assertSame(210050, Money::parse('2100,50'));
        $this->assertSame(9990, Money::parse('99.9'));
        $this->assertSame(500, Money::parse('5'));
        $this->assertSame(5, Money::parse('0,05'));
        $this->assertNull(Money::parse(''));
        $this->assertNull(Money::parse(null));
    }

    public function test_it_rejects_invalid_input(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Money::parse('12abc');
    }

    public function test_it_formats_value_for_input_field(): void
    {
        $this->assertSame('2038', Money::toInput(203800));
        $this->assertSame('2100,50', Money::toInput(210050));
        $this->assertSame('', Money::toInput(null));
    }
}