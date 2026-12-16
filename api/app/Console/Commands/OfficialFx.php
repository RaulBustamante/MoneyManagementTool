<?php

namespace App\Console\Commands;

use App\Services\Fx\OfficialFxService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solvencia:official-fx')]
#[Description('Keeps the dollar FIX of the last days and restates the dollar accounts with it')]
final class OfficialFx extends Command
{
    public function handle(OfficialFxService $fx): int
    {
        $newest = $fx->refresh(CarbonImmutable::now((string) config('solvencia.default_timezone')));
        if ($newest === null) {
            // Not a failure: the last rate and the manual one keep working (D-17).
            $this->warn('The official rate did not answer; the last one stays.');

            return self::SUCCESS;
        }

        $this->info("Official rate kept up to {$newest}.");

        return self::SUCCESS;
    }
}
