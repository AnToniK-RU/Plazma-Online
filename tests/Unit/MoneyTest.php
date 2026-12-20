<?php

namespace Tests\Unit;

use App\Support\Money;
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
}