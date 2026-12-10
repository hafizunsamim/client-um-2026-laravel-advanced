<?php

use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

// Runs the `nightly` group in a fresh process: on a fixed date, with no network,
// against its own database and a clean storage folder, like a new CI machine.

/**
 * @param  array<int, string>  $arguments
 */
function runNightly(string $today, array $arguments = []): ProcessResult
{
    $storage = sys_get_temp_dir().'/tempah-ci-'.bin2hex(random_bytes(4));
    foreach (['app/private', 'app/public', 'framework/cache/data', 'framework/sessions', 'framework/testing', 'framework/views', 'logs'] as $dir) {
        mkdir("{$storage}/{$dir}", 0777, true);
    }

    $database = 'tempah_test_nightly'.(getenv('TEST_TOKEN') ? '_'.getenv('TEST_TOKEN') : '');
    if (DB::select('select 1 from pg_database where datname = ?', [$database]) === []) {
        DB::statement("CREATE DATABASE \"{$database}\"");
    }

    return Process::path(base_path())
        ->timeout(300)
        ->env([
            'TEST_TODAY' => $today,
            'CALENDAR_URL' => 'http://127.0.0.1:9',
            'LARAVEL_STORAGE_PATH' => $storage,
            'DB_DATABASE' => $database,
            'XDEBUG_MODE' => 'off',
            'TEST_TOKEN' => false,
            'LARAVEL_PARALLEL_TESTING' => false,
            'PARATEST' => false,
        ])
        ->run([PHP_BINARY, 'vendor/bin/pest', '--group=nightly', '--no-coverage', ...$arguments]);
}

it('passes the nightly suite on a Friday with no network', function () {
    $run = runNightly('2026-03-13');

    expect($run->exitCode())->toBe(0, $run->output().$run->errorOutput());
});

it('passes the nightly suite on a Sunday with no network', function () {
    $run = runNightly('2026-03-15');

    expect($run->exitCode())->toBe(0, $run->output().$run->errorOutput());
});

it('passes every nightly test on its own, in any order', function () {
    $list = tempnam(sys_get_temp_dir(), 'tests').'.xml';
    runNightly('2026-03-11', ['--list-tests-xml='.$list]);
    $tests = collect(simplexml_load_file($list)->xpath('//*[local-name()="testMethod"]'))
        ->map(fn (SimpleXMLElement $test) => str_replace('_', '.', substr((string) $test['name'], strlen('__pest_evaluable_'))))
        ->filter()
        ->values();

    expect($tests)->not->toBeEmpty();

    foreach ($tests as $test) {
        $run = runNightly('2026-03-11', ['--filter='.$test.'$']);

        expect($run->exitCode())->toBe(0, "{$test} fails on its own:\n".$run->output());
    }
});
