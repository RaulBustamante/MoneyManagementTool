<?php

namespace App\Actions\Fortify;

use App\Models\Invitation;
use App\Models\User;
use App\Services\Ledgers\LedgerProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Registration is closed: it needs a valid, unused, unexpired invitation for that email (D-05, NFR-05).
 * The new user gets a personal and a business ledger right away (LIB-01, RN-21).
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        private readonly LedgerProvisioner $_provisioner,
    ) {}

    /**
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
            'invitation' => ['required', 'string', 'max:255'],
        ])->validate();

        $email = Str::lower($input['email']);

        return DB::transaction(function () use ($input, $email): User {
            $invitation = Invitation::query()->usable()
                ->where('token_hash', Invitation::hashToken($input['invitation']))
                ->where('email', $email)
                ->lockForUpdate()
                ->first();
            if ($invitation === null) {
                throw ValidationException::withMessages(['invitation' => 'La invitación no es válida o ya se usó.']);
            }

            $user = User::create([
                'name' => $input['name'],
                'email' => $email,
                'password' => Hash::make($input['password']),
            ]);
            $invitation->forceFill(['accepted_at' => now(), 'accepted_user_id' => $user->id])->save();
            $this->_provisioner->provision($user);

            return $user;
        });
    }
}
