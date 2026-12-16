<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Examples\ExampleDataEraser;
use App\Services\Examples\ExampleDataLoader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solvencia:example-data {user : The id of the user} {--erase : Take the example back instead}')]
#[Description('Fills an empty account with four made-up weeks, or erases them')]
final class ExampleData extends Command
{
    public function handle(ExampleDataLoader $loader, ExampleDataEraser $eraser): int
    {
        $user = User::query()->find((int) $this->argument('user'));
        if ($user === null) {
            $this->error('There is no user with that id.');

            return self::FAILURE;
        }

        try {
            $this->option('erase') ? $eraser->erase($user) : $loader->load($user);
        } catch (\DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info($this->option('erase') ? 'Example data erased; the account is empty again.' : 'Example data loaded.');

        return self::SUCCESS;
    }
}
