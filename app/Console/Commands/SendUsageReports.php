<?php

namespace App\Console\Commands;

use App\Jobs\SendUsageReport;
use App\Mail\UsageReportSummary;
use App\Models\Tenant;
use Illuminate\Bus\Batch;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Mail;

#[Signature('reports:usage {--date= : Day to report on, defaults to yesterday}')]
#[Description("Send each faculty's admins yesterday's usage report")]
class SendUsageReports extends Command
{
    public function handle(): int
    {
        $date = $this->option('date') ?: today()->subDay()->toDateString();

        // One job per email, so a retry repeats only the email that failed.
        $jobs = Tenant::with('admins')->get()->flatMap(
            fn (Tenant $tenant) => $tenant->admins->map(fn ($admin) => new SendUsageReport($tenant, $admin, $date))
        );

        Bus::batch($jobs)
            ->name("Usage reports {$date}")
            // One bad address must not cancel the rest of the batch.
            ->allowFailures()
            ->finally(fn (Batch $batch) => Mail::to(config('services.operations.email'))->send(
                new UsageReportSummary($date, $batch->totalJobs - $batch->failedJobs, $batch->failedJobs)
            ))
            ->dispatch();

        $this->info("Usage reports queued for {$date}.");

        return self::SUCCESS;
    }
}
