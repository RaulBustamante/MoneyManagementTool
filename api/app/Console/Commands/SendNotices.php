<?php

namespace App\Console\Commands;

use App\Services\Notices\NoticeDispatcher;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solvencia:send-notices')]
#[Description('Sends the notices that correspond to this moment of the day of each person, once each')]
final class SendNotices extends Command
{
    public function handle(NoticeDispatcher $notices): int
    {
        $this->info($notices->run(CarbonImmutable::now()).' notices sent.');

        return self::SUCCESS;
    }
}
