<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class YfpresensiBreakRuleTest extends TestCase
{
    public function test_monday_to_thursday_uses_three_break_pairs_for_day_shift(): void
    {
        $this->assertNull(checkFirstOutLate('11:00', 'Pagi', '2026-11-30', 0, null));
        $this->assertNull(checkSecondInLate('12:00', 'Pagi', '11:00', '2026-11-30', 0, null));
        $this->assertSame(1, checkSecondInLate('12:34', 'Pagi', '11:29', '2026-12-01', 0, null));
        $this->assertNull(checkSecondInLate('12:30', 'Pagi', '11:30', '2026-12-01', 0, null));
        $this->assertNull(checkSecondInLate('13:00', 'Pagi', '12:00', '2026-12-03', 0, null));
    }

    public function test_monday_to_thursday_uses_three_break_pairs_for_night_shift(): void
    {
        $this->assertNull(checkFirstOutLate('23:00', 'Malam', '2026-11-30', 0, null));
        $this->assertNull(checkSecondInLate('00:00', 'Malam', '23:00', '2026-11-30', 0, null));

        $this->assertNull(checkSecondInLate('00:30', 'Malam', '23:30', '2026-12-01', 0, null));
        $this->assertNull(checkSecondInLate('01:00', 'Malam', '00:00', '2026-12-03', 0, null));
    }

    public function test_monday_to_thursday_break_return_uses_three_minute_tolerance(): void
    {
        $this->assertNull(checkSecondInLate('12:03', 'Pagi', '11:00', '2026-11-30', 0, null));
        $this->assertSame(1, checkSecondInLate('12:04', 'Pagi', '11:00', '2026-11-30', 0, null));
        $this->assertSame(1, checkSecondInLate('00:04', 'Malam', '23:00', '2026-11-30', 0, null));
    }

    public function test_break_group_uses_first_out_thresholds(): void
    {
        $this->assertSame(
            1,
            senin_kamis_break_pair_for_first_out('11:29', '12:00', 'Pagi')['group'],
        );
        $this->assertSame(
            2,
            senin_kamis_break_pair_for_first_out('11:59', '12:30', 'Pagi')['group'],
        );
        $this->assertSame(
            3,
            senin_kamis_break_pair_for_first_out('12:00', '13:00', 'Pagi')['group'],
        );
        $this->assertSame(
            1,
            senin_kamis_break_pair_for_first_out('23:29', '00:00', 'Malam')['group'],
        );
        $this->assertSame(
            2,
            senin_kamis_break_pair_for_first_out('23:59', '00:30', 'Malam')['group'],
        );
        $this->assertSame(
            3,
            senin_kamis_break_pair_for_first_out('00:00', '01:00', 'Malam')['group'],
        );
    }

    public function test_monday_to_thursday_break_rules_ignore_fasting_period(): void
    {
        $this->assertNull(checkFirstOutLate('11:00', 'Pagi', '2026-03-02', 0, null));
        $this->assertSame(1, checkSecondInLate('12:04', 'Pagi', '11:00', '2026-03-02', 0, null));
    }

    public function test_friday_and_saturday_are_excluded_from_new_break_rules(): void
    {
        $this->assertFalse(is_monday_to_thursday('2026-11-29'));
        $this->assertFalse(is_monday_to_thursday('2026-12-04'));
        $this->assertFalse(is_monday_to_thursday('2026-12-05'));
    }

    public function test_punch_within_two_minutes_is_removed_after_the_first_punch(): void
    {
        $cleaned = remove_nearby_duplicate_punch_times([
            '07:44',
            '11:33',
            '12:22',
            '17:01',
            '17:01',
        ]);

        $this->assertNull($cleaned[4]);
        $this->assertSame(
            ['07:44', '11:33', '12:22', '17:01'],
            array_values(array_filter($cleaned, fn ($time) => $time !== null)),
        );
    }

    public function test_punch_more_than_two_minutes_later_is_not_removed(): void
    {
        $cleaned = remove_nearby_duplicate_punch_times([
            '17:01',
            '17:02',
            '17:04',
        ]);

        $this->assertSame(['17:01', null, '17:04'], $cleaned);
    }

    public function test_duplicate_punch_is_removed_across_midnight(): void
    {
        $cleaned = remove_nearby_duplicate_punch_times([
            '23:59',
            '00:01',
        ]);

        $this->assertSame(['23:59', null], $cleaned);
    }
}
