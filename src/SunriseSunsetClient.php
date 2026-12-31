<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

/** The only class that talks to the public API (https://sunrise-sunset.org/api). */
final class SunriseSunsetClient
{
    private const URL = 'https://api.sunrise-sunset.org/json';

    /** Returns the raw answer, or throws when the API does not answer properly. */
    public function forDate(float $lat, float $lng, string $date): array
    {
        $curl = curl_init(self::URL . '?' . http_build_query([
            'lat' => $lat,
            'lng' => $lng,
            'date' => $date,
            'formatted' => 0,
            'tzid' => 'Europe/Sarajevo',
        ]));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
        ]);
        if (PHP_OS_FAMILY === 'Windows') {
            // PHP on Windows ships without CA certificates: use the ones of the system.
            curl_setopt($curl, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }

        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        if ($body === false) {
            throw new RuntimeException('Sunrise-Sunset request failed: ' . curl_error($curl));
        }
        if ($status !== 200) {
            throw new RuntimeException("Sunrise-Sunset answered with HTTP $status");
        }

        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new RuntimeException('Sunrise-Sunset did not return valid JSON');
        }

        return $data;
    }
}
