<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

/** Pure functions: no network and no clock, so they are easy to test. All times are H:i. */
final class FlightLight
{
    public const CITIES = [
        'sarajevo' => ['name' => 'Sarajevo', 'lat' => 43.8563, 'lng' => 18.4131],
        'mostar' => ['name' => 'Mostar', 'lat' => 43.3438, 'lng' => 17.8078],
        'neum' => ['name' => 'Neum', 'lat' => 42.9228, 'lng' => 17.6156],
        'zenica' => ['name' => 'Zenica', 'lat' => 44.2034, 'lng' => 17.9077],
        'tuzla' => ['name' => 'Tuzla', 'lat' => 44.5384, 'lng' => 18.6671],
        'banja-luka' => ['name' => 'Banja Luka', 'lat' => 44.7722, 'lng' => 17.1910],
        'bihac' => ['name' => 'Bihać', 'lat' => 44.8169, 'lng' => 15.8708],
    ];

    // The hours in which DronePilot Services schedules flights.
    private const WORK_START = '08:00';
    private const WORK_END = '18:00';

    public static function isDate(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        // The comparison rejects dates that PHP would roll over, such as 2027-02-30.
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    public static function isTime(string $value): bool
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D', $value) === 1;
    }

    /** Turns the raw answer of the API into what the page needs. */
    public static function summarize(array $raw): array
    {
        $sun = $raw['results'] ?? null;
        if (!is_array($sun)) {
            throw new InvalidArgumentException('The API answer has no results');
        }
        foreach (['sunrise', 'sunset', 'civil_twilight_begin', 'civil_twilight_end'] as $field) {
            if (empty($sun[$field])) {
                throw new InvalidArgumentException("The API answer has no $field");
            }
        }

        $sunriseAt = new DateTimeImmutable($sun['sunrise']);
        $sunsetAt = new DateTimeImmutable($sun['sunset']);
        $sunrise = $sunriseAt->format('H:i');
        $sunset = $sunsetAt->format('H:i');

        return [
            'sunrise' => $sunrise,
            'sunset' => $sunset,
            'dawn' => (new DateTimeImmutable($sun['civil_twilight_begin']))->format('H:i'),
            'dusk' => (new DateTimeImmutable($sun['civil_twilight_end']))->format('H:i'),
            // The usual rule of thumb: one hour after sunrise and one hour before sunset.
            'goldenMorning' => ['from' => $sunrise, 'to' => $sunriseAt->modify('+1 hour')->format('H:i')],
            'goldenEvening' => ['from' => $sunsetAt->modify('-1 hour')->format('H:i'), 'to' => $sunset],
            // Daylight inside the working hours.
            'flightWindow' => ['from' => max($sunrise, self::WORK_START), 'to' => min($sunset, self::WORK_END)],
        ];
    }

    /** What light is there at the given time: day, twilight or night? */
    public static function lightAt(string $time, array $summary): string
    {
        return match (true) {
            $time >= $summary['sunrise'] && $time < $summary['sunset'] => 'day',
            $time >= $summary['dawn'] && $time < $summary['dusk'] => 'twilight',
            default => 'night',
        };
    }
}
