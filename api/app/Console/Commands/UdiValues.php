<?php

namespace App\Console\Commands;

use App\Services\Wealth\UdiService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solvencia:udi {--since= : first day to fetch, as YYYY-MM-DD}')]
#[Description('Keeps the value of the UDI of each day, to tell what an investment earned after inflation')]
final class UdiValues extends Command
{
    public function handle(UdiService $udi): int
    {
        $since = $this->option('since');
        if ($since !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $since) !== 1) {
            $this->error('Use --since=YYYY-MM-DD.');

            return self::INVALID;
        }

        $kept = $udi->refresh(
            CarbonImmutable::now((string) config('solvencia.default_timezone'))->startOfDay(),
            $since === null ? null : CarbonImmutable::parse((string) $since),
        );
        // Not a failure when the source does not answer: the values already kept go on working (D-17).
        $this->info("UDI values kept: {$kept}.");

        return self::SUCCESS;
    }
}
