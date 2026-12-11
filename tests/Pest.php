<?php

use App\Models\Building;
use App\Models\Facility;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Support\RecordingBroadcaster;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Issues');
pest()->use(RefreshDatabase::class)->in('Feature');

// No test may reach the network: fake what you call.
pest()->beforeEach(fn () => Http::preventStrayRequests())->in('Feature', 'Issues');

/*
|--------------------------------------------------------------------------
| Helpers shared by the suite
|--------------------------------------------------------------------------
*/

/**
 * A faculty with one building, a room (08:00–18:00, 40 seats), a hall (08:00–22:00) and three users.
 *
 * @return object{tenant: Tenant, building: Building, room: Facility, hall: Facility, admin: User, staff: User, student: User}
 */
function faculty(string $name = 'Faculty of Computing'): object
{
    $tenant = Tenant::factory()->create(['name' => $name]);
    $building = Building::factory()->create(['tenant_id' => $tenant->id]);

    return (object) [
        'tenant' => $tenant,
        'building' => $building,
        'room' => Facility::factory()->create(['building_id' => $building->id]),
        'hall' => Facility::factory()->hall()->create(['building_id' => $building->id]),
        'admin' => User::factory()->admin()->create(['tenant_id' => $tenant->id]),
        'staff' => User::factory()->create(['tenant_id' => $tenant->id]),
        'student' => User::factory()->student()->create(['tenant_id' => $tenant->id]),
    ];
}

/**
 * The form/API payload for booking a facility.
 *
 * @return array<string, mixed>
 */
function bookingPayload(Facility $facility, string $startsAt = '2026-03-10 10:00', string $endsAt = '2026-03-10 11:00', array $overrides = []): array
{
    return array_merge([
        'facility' => $facility->uuid,
        'starts_at' => $startsAt,
        'ends_at' => $endsAt,
        'purpose' => 'Tutorial',
        'attendees' => 10,
    ], $overrides);
}

/**
 * The campus calendar answers every request with "created".
 */
function fakeCalendar(): void
{
    Http::fake(['*/events' => Http::response(['id' => 'cal-1'], 201)]);
}

/**
 * Every mail addressed to $email, sent or queued.
 *
 * @return Collection<int, Mailable>
 */
function mailTo(string $email): Collection
{
    $matches = fn (Mailable $mail) => $mail->hasTo($email);

    return Mail::sent($matches)->merge(Mail::queued($matches))->values();
}

/**
 * Broadcasts recorded on a channel, e.g. "private-tenant.<uuid>".
 *
 * @return Collection<int, array{channels: array<int, string>, event: string, payload: array<string, mixed>}>
 */
function broadcastsOn(string $channel): Collection
{
    return collect(RecordingBroadcaster::$broadcasts)
        ->filter(fn (array $broadcast) => in_array($channel, $broadcast['channels'], true))
        ->values();
}

/**
 * The body of a response, streamed or not.
 */
function body(TestResponse $response): string
{
    return $response->baseResponse instanceof StreamedResponse
        ? $response->streamedContent()
        : (string) $response->getContent();
}

/**
 * Runs each task in its own process at the same time and returns what each returned.
 *
 * The processes are lined up so their first booking insert happens together. Data the tasks
 * read must be committed, so tests using this need DatabaseTruncation, not RefreshDatabase.
 *
 * @return array<int, mixed>
 */
function concurrently(Closure ...$tasks): array
{
    $dir = sys_get_temp_dir().'/tempah-'.getmypid().'-'.bin2hex(random_bytes(4));
    mkdir($dir);
    $count = count($tasks);

    // The array cache lives in one process; every child must see the same cache.
    config(['cache.default' => 'database']);
    DB::disconnect();

    $pids = [];
    foreach (array_values($tasks) as $i => $task) {
        $pid = pcntl_fork();

        if ($pid === -1) {
            throw new RuntimeException('Could not fork.');
        }

        if ($pid === 0) {
            $waited = false;
            DB::connection()->beforeExecuting(function (string $sql) use (&$waited, $dir, $i, $count): void {
                if ($waited || ! preg_match('/^insert into "bookings"/i', $sql)) {
                    return;
                }
                $waited = true;
                touch("{$dir}/ready-{$i}");
                $deadline = microtime(true) + 2;
                while (count(glob("{$dir}/ready-*")) < $count && microtime(true) < $deadline) {
                    usleep(5_000);
                }
            });

            try {
                $result = $task();
            } catch (Throwable $e) {
                $result = $e::class.': '.$e->getMessage();
            }

            file_put_contents("{$dir}/result-{$i}", serialize($result));
            posix_kill(getmypid(), SIGKILL);
        }

        $pids[] = $pid;
    }

    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
    }

    $results = [];
    foreach (array_keys($pids) as $i) {
        $file = "{$dir}/result-{$i}";
        $results[$i] = is_file($file) ? unserialize(file_get_contents($file)) : 'no result';
    }

    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);

    return $results;
}

/**
 * Empties every table. For tests that commit data (DatabaseTruncation), so later tests start clean.
 */
function emptyTables(): void
{
    $tables = collect(Schema::getTableListing(schemaQualified: false))
        ->reject(fn (string $table) => $table === 'migrations')
        ->map(fn (string $table) => '"'.$table.'"')
        ->implode(', ');

    DB::statement("TRUNCATE {$tables} RESTART IDENTITY CASCADE");
}

/**
 * The number shown next to a dashboard label, e.g. dashboardStat($response, 'Bookings this week').
 */
function dashboardStat(TestResponse $response, string $label): ?int
{
    $text = preg_replace('/\s+/', ' ', strip_tags(body($response)));

    return preg_match('/([\d,]+)%?\s*'.preg_quote($label, '/').'/', $text, $match)
        ? (int) str_replace(',', '', $match[1])
        : null;
}

/**
 * How many queries touched the bookings table while $callback ran.
 */
function bookingQueriesDuring(Closure $callback): int
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $callback();
    $queries = collect(DB::getQueryLog())->filter(fn (array $query) => str_contains($query['query'], '"bookings"'));
    DB::disableQueryLog();

    return $queries->count();
}

/**
 * A mail server that refuses some people: ['ali@example.test' => 1] fails the first attempt only.
 *
 * @param  array<string, int>  $refusals
 * @return ArrayObject<int, array{to: string, body: string}> every mail that did get through
 */
function unreliableMailServer(array $refusals): ArrayObject
{
    $delivered = new ArrayObject;
    $left = new ArrayObject($refusals);

    Event::listen(function (MessageSending $event) use ($left) {
        $to = $event->message->getTo()[0]->getAddress();

        if (($left[$to] ?? 0) > 0) {
            $left[$to]--;

            throw new RuntimeException("The mail server refused {$to}.");
        }
    });

    Event::listen(fn (MessageSent $event) => $delivered->append([
        'to' => $event->message->getTo()[0]->getAddress(),
        'body' => (string) $event->message->getHtmlBody(),
    ]));

    return $delivered;
}

/**
 * Works through every waiting job on every queue, letting time pass between retries.
 */
function workQueues(): void
{
    for ($round = 0; $round < 12 && DB::table('jobs')->exists(); $round++) {
        Artisan::call('queue:work', [
            'connection' => 'database',
            '--queue' => DB::table('jobs')->distinct()->pluck('queue')->implode(','),
            '--stop-when-empty' => true,
            '--sleep' => 0,
        ]);

        test()->travel(1)->hours();
    }
}
