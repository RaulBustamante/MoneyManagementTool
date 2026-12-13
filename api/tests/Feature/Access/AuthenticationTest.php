<?php

use App\Models\Invitation;
use App\Models\Ledger;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;

// Synthetic credentials for tests only (NFR-11).
const TEST_PASSWORD = 'Clave-de-prueba-1'; // gitleaks:allow
const NEW_USER_PASSWORD = 'Una-clave-de-prueba-9'; // gitleaks:allow

/**
 * @return array{0: User, 1: string}
 */
function userWithTwoFactor(): array
{
    $secret = app(Google2FA::class)->generateSecretKey();
    $user = User::factory()->create(['password' => TEST_PASSWORD]);
    $user->forceFill([
        'two_factor_secret' => encrypt($secret),
        'two_factor_recovery_codes' => encrypt(json_encode(['codigo-de-recuperacion'])),
        'two_factor_confirmed_at' => now(),
    ])->save();

    return [$user, $secret];
}

it('does not sign in with the password alone (TC-032, NFR-03)', function () {
    [$user] = userWithTwoFactor();

    $this->postJson('/login', ['email' => $user->email, 'password' => TEST_PASSWORD])
        ->assertOk()
        ->assertJson(['two_factor' => true]);

    $this->assertGuest();
});

it('signs in with the right TOTP code and not with a wrong one (TC-032)', function () {
    [$user, $secret] = userWithTwoFactor();
    $code = app(Google2FA::class)->getCurrentOtp($secret);
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->withSession(['login.id' => $user->id, 'login.remember' => false])
        ->postJson('/two-factor-challenge', ['code' => $wrong])
        ->assertUnprocessable();
    $this->assertGuest();

    $this->withSession(['login.id' => $user->id, 'login.remember' => false])
        ->postJson('/two-factor-challenge', ['code' => $code])
        ->assertNoContent();
    $this->assertAuthenticatedAs($user);

    $this->withHeader('Referer', 'http://localhost:5173')->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
});

it('blocks every data endpoint until the second factor is confirmed (D-06)', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/me')->assertForbidden()->assertJson(['code' => 'two_factor_required']);
});

it('reads data with email and password alone when the second factor is off (D-06)', function () {
    config(['solvencia.require_two_factor' => false]);
    $user = User::factory()->create(['password' => TEST_PASSWORD]);

    $this->postJson('/login', ['email' => $user->email, 'password' => TEST_PASSWORD])
        ->assertOk()
        ->assertJson(['two_factor' => false]);

    $this->withHeader('Referer', 'http://localhost:5173')->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $user->id);
});

it('still asks for a session when the second factor is off', function () {
    config(['solvencia.require_two_factor' => false]);

    $this->getJson('/api/me')->assertUnauthorized();
});

it('blocks a session that did not pass the TOTP challenge, even with 2FA confirmed (D-06)', function () {
    [$user] = userWithTwoFactor();

    $this->actingAs($user)->withHeader('Referer', 'http://localhost:5173')
        ->getJson('/api/me')
        ->assertForbidden()
        ->assertJson(['code' => 'two_factor_challenge_required']);
});

it('ignores "remember me" (NFR-03)', function () {
    [$user, $secret] = userWithTwoFactor();

    $this->postJson('/login', ['email' => $user->email, 'password' => TEST_PASSWORD, 'remember' => true])
        ->assertOk()->assertJson(['two_factor' => true]);
    $response = $this->postJson('/two-factor-challenge', ['code' => app(Google2FA::class)->getCurrentOtp($secret)]);

    $response->assertNoContent();
    expect(collect($response->headers->getCookies())->first(fn ($cookie) => str_starts_with($cookie->getName(), 'remember_web_')))->toBeNull();
});

it('answers the same way when the email already has an account (no account oracle)', function () {
    User::factory()->create(['email' => 'existe@example.com']);

    $this->postJson('/register', [
        'name' => 'Persona de ejemplo',
        'email' => 'existe@example.com',
        'password' => NEW_USER_PASSWORD,
        'password_confirmation' => NEW_USER_PASSWORD,
        'invitation' => 'token-falso',
    ])->assertUnprocessable()->assertJsonValidationErrors('invitation')->assertJsonMissingValidationErrors('email');
});

it('asks for a session to read data (NFR-03)', function () {
    $this->getJson('/api/me')->assertUnauthorized();
});

it('registers only with a valid invitation and provisions both ledgers (NFR-05, LIB-01)', function () {
    $payload = [
        'name' => 'Persona de ejemplo',
        'email' => 'persona@example.com',
        'password' => NEW_USER_PASSWORD,
        'password_confirmation' => NEW_USER_PASSWORD,
    ];

    $this->postJson('/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('invitation');
    $this->postJson('/register', $payload + ['invitation' => 'token-falso'])->assertUnprocessable()->assertJsonValidationErrors('invitation');

    Invitation::create(['email' => 'persona@example.com', 'token_hash' => Invitation::hashToken('token-de-prueba'), 'expires_at' => now()->addDay()]);
    $this->postJson('/register', $payload + ['invitation' => 'token-de-prueba'])->assertCreated();

    $user = User::query()->where('email', 'persona@example.com')->sole();
    expect(Ledger::query()->withoutGlobalScopes()->where('user_id', $user->id)->count())->toBe(2)
        ->and(Invitation::query()->sole()->accepted_user_id)->toBe($user->id);
});

it('rejects an expired invitation', function () {
    Invitation::create(['email' => 'tarde@example.com', 'token_hash' => Invitation::hashToken('token-viejo'), 'expires_at' => now()->subMinute()]);

    $this->postJson('/register', [
        'name' => 'Persona de ejemplo',
        'email' => 'tarde@example.com',
        'password' => NEW_USER_PASSWORD,
        'password_confirmation' => NEW_USER_PASSWORD,
        'invitation' => 'token-viejo',
    ])->assertUnprocessable()->assertJsonValidationErrors('invitation');
});

it('limits login attempts (NFR-03)', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/login', ['email' => $user->email, 'password' => 'incorrecta'])->assertUnprocessable();
    }

    $this->postJson('/login', ['email' => $user->email, 'password' => 'incorrecta'])->assertTooManyRequests();
});

it('sends security headers (NFR-03)', function () {
    $this->get('/up')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'no-referrer');
});
