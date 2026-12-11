# Tempah

Facility booking for a university: faculties, buildings, rooms, labs, halls and courts. Staff and students
book a slot, faculty admins approve it. There is a web app and an API for the mobile app.

This is the lab app for **Web Application Development with Laravel: Advanced Level** (Universiti Malaya).
Users have reported fourteen problems with it. Each one has a GitHub issue, a lab page and a set of failing tests
(Issue 6 is about measuring, so it has no tests).
Your job during the week is to fix them.

> `main` starts with the problems only. The answer to an issue is added after it is taught, one commit per issue.
> Answered so far: Issues 1, 2, 3, 4, 5, 7, 8, 9, 10, 11, 12, 13 and 14. Issue 6 is measuring only, so it has no code answer.

## Setup

You need Docker, PHP 8.5 (with `pdo_pgsql`, `redis`, `pcntl`), Composer 2 and Git.

```bash
git clone https://github.com/devhub-academy/client-um-2026-laravel-advanced.git tempah && cd tempah
cp .env.example .env
docker compose up -d
composer install
php artisan key:generate
php artisan migrate --seed
php artisan test
```

`docker compose up -d` starts Postgres 16, Redis 7, the app on <http://localhost:8000> and the campus calendar
service on port 8089. If a port is taken on your machine, change `APP_PORT`, `FORWARD_DB_PORT`,
`FORWARD_REDIS_PORT` or `FORWARD_CALENDAR_PORT` in `.env` and point `DB_PORT`, `REDIS_PORT` or
`CALENDAR_URL` at the same value.

Prefer running PHP on your machine? `php artisan serve` works too, with the Docker services still up.

The seed creates two faculties, three buildings each, 20 facilities per building, 30 people per faculty and
2,000 bookings per faculty over eight weeks (four behind, four ahead). It takes a few seconds.

Mail is never delivered: it lands in Mailpit, <http://localhost:8025>. Nothing in the course needs a paid service
or an account anywhere.

## Sign in

Every seeded account uses the password `password`.

| Email | Role | Faculty |
|---|---|---|
| `admin@computing.example.test` | Admin | Faculty of Computing |
| `staff@computing.example.test` | Staff | Faculty of Computing |
| `student@computing.example.test` | Student | Faculty of Computing |
| `admin@engineering.example.test` | Admin | Faculty of Engineering |
| `staff@engineering.example.test` | Staff | Faculty of Engineering |
| `student@engineering.example.test` | Student | Faculty of Engineering |

All people, faculties and addresses in the seed are made up.

For the API, get a token first:

```bash
curl -s -X POST http://localhost:8000/api/v1/tokens \
  -H 'Accept: application/json' \
  -d email=staff@computing.example.test -d password=password -d device_name=phone
```

## Screens

| URL | What |
|---|---|
| `/facilities` | Week availability calendar, per building |
| `/facilities/{uuid}` | One facility and its booking form |
| `/bookings` | My bookings |
| `/admin/approvals` | Bookings waiting for an admin |
| `/admin/dashboard` | Usage this week, and the usage CSV |

## Issues and their tests

| # | Day | What users report |
|---|---|---|
| 1 | 1 | Bookings made from the API ignore opening hours |
| 2 | 1 | The availability calendar takes ages to load |
| 3 | 2 | When the campus calendar is down, bookings are left half-made |
| 4 | 2 | Engineering staff can see Computing's rooms |
| 5 | 2 | Nobody knows who approved it, or why it was rejected |
| 6 | 3 | The admin dashboard feels slow, and nobody can say why |
| 7 | 3 | Under Octane the header shows the wrong faculty |
| 8 | 3 | Two people booked the same room at the same time |
| 9 | 4 | Booking a room takes three seconds |
| 10 | 4 | One bad address, and nobody got the report |
| 11 | 5 | The mobile app API leaks data and makes duplicates |
| 12 | 5 | The test suite fails on Fridays and sometimes at random |
| 13 | Bonus | Two people see the same room as free |
| 14 | Bonus | When a booking is cancelled, the slot just sits empty |

Each issue except 6 has its tests in `tests/Issues/IssueNNTest.php`. They describe what the app should do, so they are
red until the issue is fixed. Run one issue's tests with:

```bash
php artisan test --filter=Issue03
```

| Rule | |
|---|---|
| Don't change the issue tests | Change the app until they pass. Any fix that makes them green is a valid fix. |
| Keep the rest green | `php artisan test --testsuite=Feature` must stay green while you work. |
| Issues are independent | You can work on Issue 5 without having fixed Issue 4. |

At the start, `php artisan test` shows the issue tests red and everything in `tests/Feature` green.
(Issue 12 is about that suite: on some days, or without the calendar service running, part of it goes red.)

Issue 8 and 14 tests fork processes, so they need the `pcntl` extension.

## Load test

Ten people open the admin dashboard, again and again, for 60 seconds. Run it in this folder, with the app running.

Without Octane (port 8000):

```bash
docker run --rm -i --network container:$(docker compose ps -q app) \
  grafana/k6 run - < tests/load/dashboard.js
```

With Octane (port 8001, 5 workers like php -S):

```bash
docker compose exec -d -w /app app php artisan octane:start --server=frankenphp --port=8001 --workers=5
docker run --rm -i --network container:$(docker compose ps -q app) \
  -e BASE=http://localhost:8001 grafana/k6 run - < tests/load/dashboard.js
docker compose exec -w /app app php artisan octane:stop
```

Run each twice and keep the second: the first warms everything up. Compare the median (`med`) and `p(95)` of
`http_req_duration`, and only when `http_req_failed` is 0%. If k6 is installed: `k6 run tests/load/dashboard.js`.

Other scenarios in `tests/load/`, run the same way (swap the file name, add `-e BASE=http://localhost:8001` for Octane):

| Script | Acts as | Passes when |
|---|---|---|
| `facilities.js` | A student browsing availability, then one facility | Under 1% of requests fail |
| `api.js` | An app with a token reading facilities and bookings | Under 1% of requests fail |
| `booking-race.js` | 50 people booking the same slot at once (`-e PEOPLE=100` for more) | Exactly one booking is made; the rest get 422 |
| `ramp.js` | The dashboard from 0 up to `PEAK` people (default 100), then down | Watch where requests per second stop rising |

`booking-race.js` adds one booking per run, on a random Monday between 2030 and 2039.

## Composer scripts

| Script | Does |
|---|---|
| `composer setup` | Install, copy `.env`, generate the key, migrate and seed |
| `composer test` | Run the whole suite |
| `composer test:ci` | Run it in parallel, four processes |
| `composer lint` | Check code style with Pint |
| `composer analyse` | Static analysis with Larastan |

## Stack

Laravel 13, PHP 8.5, PostgreSQL 16, Redis 7, Pest 4, Blade. Installed for the week ahead:
Sanctum, `spatie/laravel-multitenancy`, Horizon, Reverb and Octane (FrankenPHP).
