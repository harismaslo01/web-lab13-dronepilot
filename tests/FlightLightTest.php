<?php

declare(strict_types=1);

use App\FlightLight;
use PHPUnit\Framework\TestCase;

final class FlightLightTest extends TestCase
{
    /** A hand-made answer of the API: the tests never use the network. */
    private function answer(string $dawn, string $sunrise, string $sunset, string $dusk): array
    {
        return ['status' => 'OK', 'results' => [
            'sunrise' => "2027-01-02T$sunrise:29+01:00",
            'sunset' => "2027-01-02T$sunset:00+01:00",
            'civil_twilight_begin' => "2027-01-02T$dawn:51+01:00",
            'civil_twilight_end' => "2027-01-02T$dusk:38+01:00",
            'day_length' => 32371,
        ]];
    }

    public function test_summarize_keeps_only_what_the_page_needs(): void
    {
        $this->assertSame([
            'sunrise' => '07:21',
            'sunset' => '16:20',
            'dawn' => '06:47',
            'dusk' => '16:52',
            'goldenMorning' => ['from' => '07:20', 'to' => '08:20'],
            'goldenEvening' => ['from' => '15:20', 'to' => '16:20'],
            'flightWindow' => ['from' => '08:00', 'to' => '16:20'],
        ], FlightLight::summarize($this->answer('06:47', '07:20', '16:20', '16:52')));
    }

    public function test_flight_window_stays_inside_working_hours_in_summer(): void
    {
        $summary = FlightLight::summarize($this->answer('04:27', '05:04', '20:32', '21:08'));

        $this->assertSame(['from' => '08:00', 'to' => '18:00'], $summary['flightWindow']);
    }

    public function test_summarize_rejects_an_answer_without_results(): void
    {
        $this->expectException(InvalidArgumentException::class);
        FlightLight::summarize(['results' => '', 'status' => 'INVALID_REQUEST']);
    }

    public function test_summarize_rejects_a_missing_field(): void
    {
        $raw = $this->answer('06:47', '07:20', '16:20', '16:52');
        unset($raw['results']['sunset']);

        $this->expectException(InvalidArgumentException::class);
        FlightLight::summarize($raw);
    }

    public function test_light_at_knows_day_twilight_and_night(): void
    {
        $summary = FlightLight::summarize($this->answer('06:47', '07:20', '16:20', '16:52'));

        $this->assertSame('night', FlightLight::lightAt('06:46', $summary));
        $this->assertSame('twilight', FlightLight::lightAt('06:47', $summary));
        $this->assertSame('day', FlightLight::lightAt('07:20', $summary));
        $this->assertSame('twilight', FlightLight::lightAt('16:20', $summary));
        $this->assertSame('night', FlightLight::lightAt('20:00', $summary));
    }

    public function test_invalid_dates_and_times_are_rejected(): void
    {
        $this->assertTrue(FlightLight::isDate('2028-02-29'));
        $this->assertFalse(FlightLight::isDate('2027-02-30'));
        $this->assertFalse(FlightLight::isDate('sutra'));
        $this->assertTrue(FlightLight::isTime('23:59'));
        $this->assertFalse(FlightLight::isTime('24:00'));
        $this->assertFalse(FlightLight::isTime('9:00'));
    }
}
