<?php

namespace Tests\Feature\Modules;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountMailSecurityT173Test extends TestCase
{
    use RefreshDatabase;

    private function registrationInput(): array
    {
        return ['first_names' => 'Persona', 'last_names' => 'Prueba',
            'document_type' => 'DNI', 'document_number' => '00000000',
            'email' => 'nuevo@example.test', 'password' => 'Demo-password-2026',
            'password_confirmation' => 'Demo-password-2026'];
    }

    private function enable(bool $on = true): void
    {
        config(['market.account_mail_enabled' => $on]);
    }

    public function test_switch_is_off_by_default(): void
    {
        $this->assertFalse(config('market.account_mail_enabled'));
    }

    public function test_routes_return_404_when_switch_is_off(): void
    {
        $user = User::factory()->create();
        $this->get('/tienda/olvide-contrasena')->assertNotFound();
        $this->post('/tienda/olvide-contrasena', ['email' => 'a@example.test'])->assertNotFound();
        $this->get('/tienda/restablecer-contrasena/token')->assertNotFound();
        $this->post('/tienda/restablecer-contrasena/token', [])->assertNotFound();
        $this->actingAs($user)->get('/tienda/verificar-correo')->assertNotFound();
        $this->actingAs($user)->post('/tienda/verificar-correo/reenviar')->assertNotFound();
    }

    public function test_registration_is_unchanged_when_switch_is_off(): void
    {
        Notification::fake();
        $this->post('/tienda/registro', $this->registrationInput())->assertRedirect('/tienda/carrito');
        Notification::assertNothingSent();
        $this->assertNull(User::where('email', 'nuevo@example.test')->first()->email_verified_at);
        // Sin verificar, el pedido no se bloquea por correo (falla por otra validación, no por 403).
        $this->postJson('/api/v1/tienda/pedidos', [])->assertStatus(422);
    }

    public function test_forgot_password_sends_link_and_response_is_identical_for_unknown_email(): void
    {
        $this->enable();
        Notification::fake();
        $user = User::factory()->create(['email' => 'real@example.test']);

        $known = $this->from('/tienda/olvide-contrasena')->post('/tienda/olvide-contrasena', ['email' => 'real@example.test']);
        $unknown = $this->from('/tienda/olvide-contrasena')->post('/tienda/olvide-contrasena', ['email' => 'nadie@example.test']);

        $known->assertRedirect('/tienda/olvide-contrasena')->assertSessionHas('status');
        $unknown->assertRedirect('/tienda/olvide-contrasena')->assertSessionHas('status');
        $this->assertSame(session('status'), $known->getSession()->get('status'));
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_google_accounts_do_not_receive_reset_links(): void
    {
        $this->enable();
        Notification::fake();
        $user = User::factory()->create(['email' => 'g@example.test']);
        DB::table('tienda_identidades_oauth')->insert(['usuario_id' => $user->id, 'proveedor' => 'google',
            'provider_subject' => 'sub-1', 'created_at' => now(), 'updated_at' => now()]);

        $this->post('/tienda/olvide-contrasena', ['email' => 'g@example.test'])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_full_reset_flow_changes_password_and_audits(): void
    {
        $this->enable();
        $user = User::factory()->create(['email' => 'real@example.test', 'password' => 'Vieja-password-2026']);
        $token = Password::broker()->createToken($user);

        $this->get('/tienda/restablecer-contrasena/'.$token)->assertOk()->assertSee('Nueva contraseña');
        $this->post('/tienda/restablecer-contrasena/'.$token, [
            'token' => $token, 'email' => 'real@example.test',
            'password' => 'Nueva-password-2026', 'password_confirmation' => 'Nueva-password-2026',
        ])->assertRedirect(route('tienda.login'));

        $this->assertTrue(Hash::check('Nueva-password-2026', $user->fresh()->password));
        $this->assertDatabaseHas('tienda_eventos_auditoria', [
            'nombre_evento' => 'cuenta.contrasena_restablecida', 'tipo_sujeto' => 'usuario', 'sujeto_id' => $user->id,
        ]);
    }

    public function test_reset_with_bad_token_or_weak_password_fails(): void
    {
        $this->enable();
        $user = User::factory()->create(['email' => 'real@example.test', 'password' => 'Vieja-password-2026']);
        $token = Password::broker()->createToken($user);

        $this->post('/tienda/restablecer-contrasena/malo', ['token' => 'malo', 'email' => 'real@example.test',
            'password' => 'Nueva-password-2026', 'password_confirmation' => 'Nueva-password-2026'])->assertSessionHasErrors('email');
        $this->post('/tienda/restablecer-contrasena/'.$token, ['token' => $token, 'email' => 'real@example.test',
            'password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('Vieja-password-2026', $user->fresh()->password));
    }

    public function test_forgot_password_is_throttled(): void
    {
        $this->enable();
        Notification::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/tienda/olvide-contrasena', ['email' => 'x@example.test'])->assertSessionHas('status');
        }
        $this->post('/tienda/olvide-contrasena', ['email' => 'x@example.test'])->assertStatus(429);
    }

    public function test_registration_sends_verification_and_blocks_orders_until_verified(): void
    {
        $this->enable();
        Notification::fake();
        $this->post('/tienda/registro', $this->registrationInput())->assertRedirect(route('tienda.verificacion.aviso'));
        $user = User::where('email', 'nuevo@example.test')->first();
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/tienda/verificar-correo')->assertOk()->assertSee('Verifica tu correo');
        $this->postJson('/api/v1/tienda/pedidos', [])->assertStatus(403)->assertJson(['code' => 'EMAIL_NOT_VERIFIED']);

        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())]);
        $this->get($url)->assertRedirect('/tienda/carrito');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->postJson('/api/v1/tienda/pedidos', [])->assertStatus(422);
    }

    public function test_verification_link_with_wrong_hash_is_rejected_and_resend_works(): void
    {
        $this->enable();
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $bad = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => 'x']);
        $this->actingAs($user)->get($bad)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        $this->actingAs($user)->post('/tienda/verificar-correo/reenviar')->assertSessionHas('status');
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_google_accounts_are_not_blocked_from_orders(): void
    {
        $this->enable();
        $user = User::factory()->unverified()->create();
        DB::table('tienda_identidades_oauth')->insert(['usuario_id' => $user->id, 'proveedor' => 'google',
            'provider_subject' => 'sub-2', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($user)->postJson('/api/v1/tienda/pedidos', [])->assertStatus(422);
    }
}
