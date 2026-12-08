<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class VaultSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Google2FA $google2fa;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame(':memory:', config('database.connections.sqlite.database'), 'Tests must never touch the real vault database.');

        $this->google2fa = new Google2FA;
        $this->secret = $this->google2fa->generateSecretKey();
    }

    private function userWithTwoFactor(): User
    {
        return tap(User::factory()->create(), fn (User $user) => $user->forceFill([
            'two_factor_secret' => encrypt($this->secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['a-b'])),
            'two_factor_confirmed_at' => now(),
        ])->save());
    }

    /** Password confirmed, but no 2FA challenge passed: what an attacker with the master password has. */
    private function passwordOnlySession(User $user): static
    {
        return $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);
    }

    public function test_fortify_routes_are_not_registered(): void
    {
        foreach (['/user/two-factor-secret-key', '/user/two-factor-recovery-codes', '/user/two-factor-qr-code'] as $uri) {
            $this->passwordOnlySession($this->userWithTwoFactor())->get($uri)->assertNotFound();
        }
    }

    public function test_master_password_alone_cannot_disable_two_factor(): void
    {
        $user = $this->userWithTwoFactor();

        $this->passwordOnlySession($user)
            ->delete('/two-factor-authentication', ['code' => $this->google2fa->getCurrentOtp($this->secret)])
            ->assertRedirect(route('two-factor.challenge'));

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_master_password_alone_cannot_open_two_factor_settings(): void
    {
        $this->passwordOnlySession($this->userWithTwoFactor())
            ->get('/two-factor-authentication')
            ->assertRedirect(route('two-factor.challenge'));
    }

    public function test_disabling_two_factor_requires_a_valid_code(): void
    {
        $user = $this->userWithTwoFactor();

        $this->passwordOnlySession($user)
            ->withSession(['two_factor_verified_at' => time(), 'two_factor_verified_user_id' => $user->id])
            ->delete('/two-factor-authentication', ['code' => '000000'])
            ->assertSessionHasErrors('disable_code');

        $this->assertTrue($user->fresh()->hasEnabledTwoFactorAuthentication());
    }

    public function test_totp_code_cannot_be_replayed(): void
    {
        $user = $this->userWithTwoFactor();
        $code = $this->google2fa->getCurrentOtp($this->secret);

        $this->actingAs($user)->post('/two-factor-challenge', ['code' => $code])
            ->assertRedirect(route('home'));

        $this->actingAs($user)->withSession([])->post('/two-factor-challenge', ['code' => $code])
            ->assertSessionHasErrors('code');
    }

    public function test_unenrolled_user_is_sent_to_two_factor_setup(): void
    {
        $this->passwordOnlySession(User::factory()->create())
            ->get('/passwords')
            ->assertRedirect(route('two-factor.settings'));
    }

    public function test_registration_is_closed_once_an_account_exists(): void
    {
        $this->get('/register')->assertOk();

        User::factory()->create();

        $this->get('/register')->assertNotFound();
    }

    public function test_vault_entries_can_be_updated_and_are_scoped_to_owner(): void
    {
        $owner = $this->userWithTwoFactor();
        $entry = $owner->passwords()->create(['site_name' => 'a', 'username' => 'u', 'password' => 'original-secret']);
        $verified = ['auth.password_confirmed_at' => time(), 'two_factor_verified_at' => time()];

        $this->actingAs($owner)->withSession($verified + ['two_factor_verified_user_id' => $owner->id])
            ->put("/passwords/{$entry->id}", ['site_name' => 'b', 'username' => 'u2', 'password' => ''])
            ->assertRedirect(route('passwords.index'));

        $entry->refresh();
        $this->assertSame('b', $entry->site_name);
        $this->assertSame('original-secret', $entry->password);
        $this->assertNotSame('original-secret', $entry->getRawOriginal('password'));

        $other = $this->userWithTwoFactor();
        $this->actingAs($other)->withSession($verified + ['two_factor_verified_user_id' => $other->id])
            ->postJson("/passwords/{$entry->id}/reveal")
            ->assertNotFound();
    }

    public function test_login_never_sets_a_remember_cookie(): void
    {
        $user = User::factory()->create(['password' => 'Correct-Horse-9!']);

        $response = $this->post('/login', ['email' => $user->email, 'password' => 'Correct-Horse-9!', 'remember' => 'on']);

        $this->assertAuthenticatedAs($user);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertStringStartsNotWith('remember_web_', $cookie->getName());
        }
    }
}
