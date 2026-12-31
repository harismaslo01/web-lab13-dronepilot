![CI](https://github.com/harismaslo01/web-lab13-dronepilot/actions/workflows/ci.yml/badge.svg)

# DronePilot: daylight planner for drone flights

**Live:** https://web-lab13-dronepilot-production.up.railway.app

Choose a city in Bosnia and Herzegovina, a date and a time. The page shows whether the flight would be in daylight, when the sun rises and sets, and when the golden hour for filming is. IT 2001 Web Programming, Lab 13.

The page calls `api/flight-light.php`, and that endpoint calls the [Sunrise-Sunset](https://sunrise-sunset.org/api) API. No API key is needed.

## Endpoints

| Request | Answer |
| --- | --- |
| `GET /api/flight-light.php?city=mostar&date=2027-01-02&time=10:00` | the light at that time and the sun times of the day |
| `GET /api/health.php` | the status and the commit that is live |

## Run it locally

```
composer install
php -S localhost:8000 -t public
vendor/bin/phpunit
```

## Red run (not deployed)

TODO: add the link of the red run (Task 5)
