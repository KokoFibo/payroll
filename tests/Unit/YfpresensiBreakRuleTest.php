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

    public function test_new_regular_break_rules_are_not_applied_during_fasting_period(): void
    {
        $this->assertFalse(regular_break_schedule_applies('2026-03-02', 'Pagi', 0));
    }

    public function test_regular_day_shift_uses_three_break_groups_on_sunday_and_saturday(): void
    {
        $this->assertNull(checkFirstOutLate('11:00', 'Pagi', '2026-12-06', 0, null));
        $this->assertNull(checkSecondInLate('12:03', 'Pagi', '11:00', '2026-12-06', 0, null));
        $this->assertSame(1, checkSecondInLate('12:04', 'Pagi', '11:00', '2026-12-06', 0, null));
        $this->assertNull(checkSecondInLate('12:33', 'Pagi', '11:30', '2026-12-05', 0, null));
        $this->assertSame(1, checkSecondInLate('12:34', 'Pagi', '11:30', '2026-12-05', 0, null));
        $this->assertNull(checkSecondInLate('13:03', 'Pagi', '12:00', '2026-12-05', 0, null));
    }

    public function test_regular_friday_day_shift_uses_one_break_group(): void
    {
        $this->assertSame(1, checkFirstOutLate('11:29', 'Pagi', '2026-12-04', 0, null));
        $this->assertNull(checkFirstOutLate('11:30', 'Pagi', '2026-12-04', 0, null));
        $this->assertNull(checkSecondInLate('13:03', 'Pagi', '11:30', '2026-12-04', 0, null));
        $this->assertSame(1, checkSecondInLate('13:04', 'Pagi', '11:30', '2026-12-04', 0, null));
    }

    public function test_regular_night_shift_uses_three_break_groups_on_sunday_and_friday(): void
    {
        $this->assertNull(checkFirstOutLate('23:00', 'Malam', '2026-12-06', 0, null));
        $this->assertNull(checkSecondInLate('00:03', 'Malam', '23:00', '2026-12-06', 0, null));
        $this->assertSame(1, checkSecondInLate('00:04', 'Malam', '23:00', '2026-12-06', 0, null));
        $this->assertNull(checkSecondInLate('00:33', 'Malam', '23:30', '2026-12-04', 0, null));
        $this->assertSame(1, checkSecondInLate('00:34', 'Malam', '23:30', '2026-12-04', 0, null));
        $this->assertNull(checkSecondInLate('01:03', 'Malam', '00:00', '2026-12-04', 0, null));
    }

    public function test_regular_saturday_night_keeps_late_first_out_in_second_group(): void
    {
        $matched = regular_break_pair_for_first_out('22:10', '22:15', 'Malam', '2026-12-05');

        $this->assertSame(2, $matched['group']);
        $this->assertNull(checkSecondInLate('22:03', 'Malam', '21:00', '2026-12-05', 0, null));
        $this->assertSame(1, checkSecondInLate('22:15', 'Malam', '22:10', '2026-12-05', 0, null));
    }

    public function test_special_jobs_and_fasting_keep_old_break_rules(): void
    {
        $this->assertFalse(regular_break_schedule_applies('2026-12-05', 'Malam', 17));
        $this->assertFalse(regular_break_schedule_applies('2026-12-05', 'Malam', 21));
        $this->assertFalse(regular_break_schedule_applies('2026-12-05', 'Malam', 18));
        $this->assertFalse(regular_break_schedule_applies('2026-03-02', 'Pagi', 0));
    }

    public function test_regular_night_shift_allowance_is_zero_when_late(): void
    {
        $this->assertTrue(is_shift_malam_eligible('Malam', 0, 8, '2026-12-08', 0));
        $this->assertFalse(is_shift_malam_eligible('Malam', 1, 8, '2026-12-08', 0));
        $this->assertTrue(is_shift_malam_eligible('Malam', 0, 6, '2026-12-05', 0));
        $this->assertFalse(is_shift_malam_eligible('Malam', 0, 5.9, '2026-12-05', 0));
        $this->assertFalse(is_shift_malam_eligible('Pagi', 0, 8, '2026-12-08', 0));
    }

    public function test_first_half_only_does_not_count_as_late(): void
    {
        $this->assertTrue(has_only_first_half_punches('07:41', '11:01', null, null, null, null));
        $this->assertNull(late_check_jam_kerja_only('07:41', '11:01', null, null, 'Pagi', '2026-12-10', 0, null));
        $this->assertNull(late_check_detail('07:41', '11:01', null, null, null, 'Pagi', '2026-12-10', 0, null));
        $this->assertSame(3, hitung_jam_kerja('07:41', '11:01', null, null, null, 'Pagi', '2026-12-10', 0, null));
        $this->assertFalse(has_only_first_half_punches('07:41', '11:01', null, '16:03', null, null));
    }

    public function test_friday_uses_half_hour_floor_except_security(): void
    {
        $this->assertSame(7.5, finalize_jam_kerja(7.5, 'Pagi', '2026-12-11', 0));
        $this->assertSame(6.5, finalize_jam_kerja(6.7, 'Pagi', '2026-12-11', 0));
        $this->assertSame(4.5, finalize_jam_kerja(4.7, 'Malam', '2026-12-11', 0));
        $this->assertSame(7.5, finalize_jam_kerja(7.8, 'Pagi', '2026-12-11', 21));
        $this->assertSame(6.5, finalize_jam_kerja(6.7, 'Malam', '2026-12-11', 21));
        $this->assertSame(7, finalize_jam_kerja(7.5, 'Pagi', '2026-12-11', 17));
        $this->assertSame(7, finalize_jam_kerja(7.5, 'Pagi', '2026-12-12', 21));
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
