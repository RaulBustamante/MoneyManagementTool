<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/**
 * Writes the keys straight to .env and never shows them. Changing them later disconnects every device,
 * so existing keys are left alone.
 */
#[Signature('solvencia:push-keys')]
#[Description('Creates the VAPID keys that let the app send notices, only if there are none')]
final class CreatePushKeys extends Command
{
    public function handle(): int
    {
        $path = $this->laravel->environmentFilePath();
        $current = is_file($path) ? file_get_contents($path) : false;
        if ($current === false) {
            $this->error('There is no .env file to write to.');

            return self::FAILURE;
        }
        if (preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $current) === 1) {
            $this->info('The keys were already there.');

            return self::SUCCESS;
        }

        $keys = VAPID::createVapidKeys();
        $clean = rtrim((string) preg_replace('/^VAPID_(PUBLIC|PRIVATE)_KEY=.*\R?/m', '', $current));
        file_put_contents($path, "{$clean}\n\nVAPID_PUBLIC_KEY={$keys['publicKey']}\nVAPID_PRIVATE_KEY={$keys['privateKey']}\n", LOCK_EX);
        $this->info('Keys created. Run "php artisan config:cache" if the configuration is cached.');

        return self::SUCCESS;
    }
}
