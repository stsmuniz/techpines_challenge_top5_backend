<?php

namespace Tests\Unit\Rules;

use App\Enums\SongStatus;
use App\Rules\EnumValue;
use Tests\TestCase;

class EnumValueTest extends TestCase
{
    public function testPassesWithValidValue()
    {
        $rule = new EnumValue(SongStatus::class);

        $passes = true;

        $rule->validate(
            'status',
            SongStatus::PENDING->value(),
            function ($message) use (&$passes) {
                $passes = false;
            }
        );

        $this->assertTrue($passes);
    }

    public function testFailsWithInvalidValue()
    {
        $rule = new EnumValue(SongStatus::class);

        $failed = false;
        $rule->validate('status', 'invalid', function ($message) use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }

    public function testFailsWithEmptyValue()
    {
        $rule = new EnumValue(SongStatus::class);

        $failed = false;
        $rule->validate('status', '', function ($message) use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }

    public function testFailsWithNullValue()
    {
        $rule = new EnumValue(SongStatus::class);

        $failed = false;
        $rule->validate('status', null, function ($message) use (&$failed) {
            $failed = true;
        });

        $this->assertTrue($failed);
    }
}
