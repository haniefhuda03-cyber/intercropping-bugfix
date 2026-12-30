<?php

namespace Tests\Unit;

use App\Models\Device;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DeviceCodeTest extends TestCase
{
    #[DataProvider('codes')]
    public function test_device_code_contract(string $code, bool $allowed): void
    {
        if ($allowed) {
            $this->assertMatchesRegularExpression(Device::CODE, $code);
        } else {
            $this->assertDoesNotMatchRegularExpression(Device::CODE, $code);
        }
    }

    public static function codes(): iterable
    {
        yield 'one digit' => ['0', true];
        yield 'maximum length' => ['a-'.str_repeat('1', 46), true];
        yield 'too long' => [str_repeat('a', 49), false];
        yield 'empty' => ['', false];
        yield 'leading dash' => ['-a', false];
        yield 'reserved archive' => ['legacy-archive', false];
        yield 'reserved namespace' => ['legacy-new', false];
        yield 'uppercase' => ['Plot-a', false];
        yield 'extra topic level' => ['plot/a', false];
        yield 'trailing newline' => ["plot-a\n", false];
    }
}
