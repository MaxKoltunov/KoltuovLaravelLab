<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use phpseclib3\Crypt\RSA;
use Tests\TestCase;

class ProfileTokenTest extends TestCase
{
    use RefreshDatabase;

    private function preparePassport(): void
    {
        // Независимые тестовые ключи: не используем ключи рабочего приложения.
        $privateKey = RSA::createKey(2048);
        config([
            'passport.private_key' => $privateKey->toString('PKCS8'),
            'passport.public_key' => $privateKey->getPublicKey()->toString('PKCS8'),
        ]);

        app(ClientRepository::class)->createPersonalAccessGrantClient('Test API', 'users');
    }

    public function test_guest_cannot_manage_tokens(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->post(route('profile.tokens.store'), ['name' => 'Postman'])->assertRedirect(route('login'));
        $this->delete(route('profile.tokens.destroy', 'token'))->assertRedirect(route('login'));
    }

    public function test_token_name_is_required(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('profile.show'))
            ->post(route('profile.tokens.store'), ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_user_can_generate_token_and_use_it_for_api(): void
    {
        $this->withoutVite();
        $this->preparePassport();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('profile.tokens.store'), ['name' => 'Postman']);
        $response->assertOk()->assertViewHas('plainToken');
        $plainToken = $response->viewData('plainToken');
        $this->assertNotEmpty($plainToken);
        $response->assertSee($plainToken);
        $token = $user->tokens()->sole();
        $this->assertSame('Postman', $token->name);
        $this->assertFalse($token->revoked);

        $this->get(route('profile.show'))->assertOk()->assertDontSee($plainToken);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$plainToken])
            ->assertOk()->assertJsonPath('id', $user->id);

        $this->actingAs($user, 'web')->delete(route('profile.tokens.destroy', $token->id))
            ->assertRedirect(route('profile.show'));
        $this->assertTrue($token->fresh()->revoked);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/user', ['Authorization' => 'Bearer '.$plainToken])
            ->assertUnauthorized();
    }

    public function test_user_cannot_revoke_another_users_token(): void
    {
        $this->preparePassport();
        $owner = User::factory()->create();
        $token = $owner->createToken('Private token')->getToken();

        $this->actingAs(User::factory()->create())
            ->delete(route('profile.tokens.destroy', $token->id))
            ->assertNotFound();

        $this->assertFalse($token->fresh()->revoked);
    }
}
