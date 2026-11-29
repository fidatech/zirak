<?php

namespace Tests\Unit;

use App\Support\Digits;
use PHPUnit\Framework\TestCase;

class DigitsTest extends TestCase
{
    public function test_persian_and_arabic_digits_become_latin(): void
    {
        $this->assertSame('123456', Digits::toLatin('۱۲۳۴۵۶'));
        $this->assertSame('0789', Digits::toLatin('٠٧٨٩'));
        $this->assertSame('ZRK-26', Digits::toLatin('ZRK-۲۶'));
    }
}
