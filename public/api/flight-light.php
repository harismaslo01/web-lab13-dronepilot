<?php

// GET api/flight-light.php?city=mostar&date=2027-01-02&time=10:00 -> JSON

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\FlightLight;
use App\SunriseSunsetClient;

function respond(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$now = new DateTimeImmutable('now', new DateTimeZone('Europe/Sarajevo'));

$key = $_GET['city'] ?? 'sarajevo';
$date = $_GET['date'] ?? $now->format('Y-m-d');
$time = $_GET['time'] ?? '10:00';

if (!is_string($key) || !isset(FlightLight::CITIES[$key])) {
    respond(400, ['error' => 'Nepoznat grad.']);
}
if (!is_string($date) || !FlightLight::isDate($date)) {
    respond(400, ['error' => 'Datum nije ispravan.']);
}
if (!is_string($time) || !FlightLight::isTime($time)) {
    respond(400, ['error' => 'Vrijeme nije ispravno.']);
}

$city = FlightLight::CITIES[$key];

try {
    $raw = (new SunriseSunsetClient())->forDate($city['lat'], $city['lng'], $date);
    $summary = FlightLight::summarize($raw);
} catch (RuntimeException | InvalidArgumentException $e) {
    error_log($e->getMessage());
    respond(502, ['error' => 'Podaci trenutno nisu dostupni, pokušajte ponovo.']);
}

respond(200, [
    'city' => $city['name'],
    'date' => $date,
    'time' => $time,
    'light' => FlightLight::lightAt($time, $summary),
] + $summary);
