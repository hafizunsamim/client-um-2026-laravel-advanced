# Tempah

Facility booking for a university: faculties, buildings, rooms, labs, halls and courts. Staff and students
book a slot, faculty admins approve it. There is a web app and an API for the mobile app.

This is the lab app for **Web Application Development with Laravel: Advanced Level** (Universiti Malaya).
Users have reported thirteen problems with it. Each one has a GitHub issue, a lab page and a set of failing tests.
Your job during the week is to fix them.

> `main` starts with the problems only. The answer to an issue is added after it is taught, one commit per issue.
> Answered so far: Issues 1, 2 and 3.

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

Mail is never sent: it is written to `storage/logs/laravel.log`. Nothing in the course needs a paid service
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
| 6 | 3 | Under Octane the header shows the wrong faculty |
| 7 | 3 | Two people booked the same room at the same time |
| 8 | 4 | Booking a room takes three seconds |
| 9 | 4 | One bad address, and nobody got the report |
| 10 | 5 | The mobile app API leaks data and makes duplicates |
| 11 | 5 | The test suite fails on Fridays and sometimes at random |
| 12 | Bonus | Two people see the same room as free |
| 13 | Bonus | When a booking is cancelled, the slot just sits empty |

Each issue has its tests in `tests/Issues/IssueNNTest.php`. They describe what the app should do, so they are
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
(Issue 11 is about that suite: on some days, or without the calendar service running, part of it goes red.)

Issue 7 and 13 tests fork processes, so they need the `pcntl` extension.

## Load test

With the app running on port 8000, five people open the admin dashboard for 20 seconds:

```bash
docker run --rm -i grafana/k6 run - < tests/load/dashboard.js
```

On Linux add `--add-host=host.docker.internal:host-gateway` after `-i`. If k6 is installed:
`k6 run -e BASE=http://localhost:8000 tests/load/dashboard.js`.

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
