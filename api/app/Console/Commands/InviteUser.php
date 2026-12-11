<?php

namespace App\Console\Commands;

use App\Models\Invitation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('solvencia:invite {email : Who can register} {--days=7 : Days before the invitation expires}')]
#[Description('Creates a one-time registration invitation and shows its token once')]
final class InviteUser extends Command
{
    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('That is not a valid email.');

            return self::FAILURE;
        }

        $token = Str::random(48);
        Invitation::create([
            'email' => $email,
            'token_hash' => Invitation::hashToken($token),
            'expires_at' => now()->addDays(max(1, (int) $this->option('days'))),
        ]);

        $this->info("Invitation for {$email}. Share this token privately; it is shown only once:");
        $this->line($token);

        return self::SUCCESS;
    }
}
