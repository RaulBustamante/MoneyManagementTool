<?php

namespace App\Console\Commands;

use App\Services\Agenda\AgendaService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solvencia:extend-agenda')]
#[Description('Creates the next occurrences of recurring commitments up to the agenda horizon')]
final class ExtendAgenda extends Command
{
    public function handle(AgendaService $agenda): int
    {
        $this->info($agenda->extendAll(CarbonImmutable::today()).' commitments added to the agenda.');

        return self::SUCCESS;
    }
}
