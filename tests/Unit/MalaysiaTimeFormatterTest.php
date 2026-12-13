<?php

namespace Tests\Unit;

use App\Services\MalaysiaTimeFormatter;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class MalaysiaTimeFormatterTest extends TestCase
{
    public function test_utc_timestamp_is_displayed_as_malaysia_time_across_year_boundary(): void
    {
        $timestamp = CarbonImmutable::parse('2026-12-31T16:05:06Z');

        $this->assertSame('01/01/2027 12:05:06 AM', MalaysiaTimeFormatter::dateTime($timestamp));
        $this->assertSame('01/01/2027', MalaysiaTimeFormatter::date($timestamp));
    }

    public function test_local_naive_timestamp_is_not_shifted_twice(): void
    {
        $this->assertSame(
            '31/12/2026 11:59:59 PM',
            MalaysiaTimeFormatter::dateTime('2026-12-31 23:59:59')
        );
    }

    public function test_utc_instants_follow_malaysia_month_end_boundaries(): void
    {
        $beforeMidnight = CarbonImmutable::parse('2026-01-31T15:59:59Z');
        $afterMidnight = CarbonImmutable::parse('2026-01-31T16:00:00Z');

        $this->assertSame('31/01/2026 11:59:59 PM', MalaysiaTimeFormatter::dateTime($beforeMidnight));
        $this->assertSame('01/02/2026 12:00:00 AM', MalaysiaTimeFormatter::dateTime($afterMidnight));
    }

    public function test_null_dates_have_a_stable_placeholder(): void
    {
        $this->assertSame('—', MalaysiaTimeFormatter::dateTime(null));
        $this->assertSame('—', MalaysiaTimeFormatter::date(null));
    }
}
