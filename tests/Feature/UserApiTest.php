<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\Passport;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private function registrationData(array $changes = []): array
    {
        return array_replace([
            'name' => 'Новый пользователь',
            'username' => 'new_zoologist',
            'email' => 'new_zoologist@example.com',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ], $changes);
    }

    private function updateData(User $user, array $changes = []): array
    {
        return array_replace([
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
        ], $changes);
    }

    public function test_guest_cannot_access_user_api(): void
    {
        $user = User::factory()->create();

        $this->get('/api/users')->assertUnauthorized();
        $this->get('/api/users/'.$user->username)->assertUnauthorized();
        $this->postJson('/api/users', $this->registrationData())->assertUnauthorized();
        $this->putJson('/api/users/'.$user->username, $this->updateData($user))->assertUnauthorized();
    }

    public function test_user_can_read_catalog_without_exposing_other_users_private_data(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($actor);

        $this->get('/api/users')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.email', $actor->email)
            ->assertJsonPath('data.1.username', $other->username)
            ->assertJsonPath('data.1.turtles_count', 0)
            ->assertJsonPath('data.1.turtles', [])
            ->assertJsonMissingPath('data.1.email')
            ->assertJsonMissingPath('data.1.is_admin')
            ->assertJsonMissingPath('data.1.password')
            ->assertJsonMissingPath('data.0.password');

        $this->get('/api/users/'.$other->username)
            ->assertOk()->assertJsonPath('data.id', $other->id)
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.remember_token');

        $this->get('/api/users/'.$actor->username)
            ->assertOk()->assertJsonPath('data.email', $actor->email);

        $this->get('/api/users/nonexistent_user')->assertNotFound();
    }

    public function test_authenticated_user_can_create_account_without_granting_admin_role(): void
    {
        $actor = User::factory()->create();
        Passport::actingAs($actor);

        $response = $this->postJson('/api/users', $this->registrationData(['is_admin' => true]))
            ->assertCreated()->assertJsonPath('data.username', 'new_zoologist')
            ->assertJsonPath('data.turtles_count', 0)
            ->assertJsonPath('data.turtles', [])
            ->assertJsonMissingPath('data.password');

        $created = User::where('username', 'new_zoologist')->firstOrFail();
        $response->assertHeader('Location', route('api.users.show', $created));
        $this->assertFalse($created->isAdmin());
        $this->assertTrue(Hash::check('test-password', $created->password));
        $this->getJson('/api/user')->assertJsonPath('id', $actor->id);
    }

    public function test_registration_validates_username_email_and_password(): void
    {
        $actor = User::factory()->create();
        Passport::actingAs($actor);

        $this->post('/api/users', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'username', 'email', 'password']);

        $this->postJson('/api/users', $this->registrationData([
            'username' => 'Bad name',
            'email' => '123@gmail',
            'password_confirmation' => 'different',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['username', 'email', 'password']);

        $this->postJson('/api/users', $this->registrationData([
            'username' => $actor->username,
            'email' => $actor->email,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);

        $this->assertDatabaseCount('users', 1);
    }

    public function test_user_can_update_own_name_and_username_but_not_role(): void
    {
        $actor = User::factory()->create();
        $oldUsername = $actor->username;
        $oldPassword = $actor->password;
        Passport::actingAs($actor);

        $this->putJson('/api/users/'.$oldUsername, $this->updateData($actor, [
            'name' => 'Обновлённое имя',
            'username' => 'updated_zoologist',
            'is_admin' => true,
        ]))->assertOk()->assertJsonPath('data.username', 'updated_zoologist')
            ->assertJsonPath('data.is_admin', false);

        $this->assertSame($oldPassword, $actor->fresh()->password);
        $this->assertFalse($actor->fresh()->isAdmin());
        $this->getJson('/api/users/'.$oldUsername)->assertNotFound();
        $this->getJson('/api/users/updated_zoologist')->assertOk();
    }

    public function test_user_cannot_update_another_account_even_as_admin(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($actor);

        $this->putJson('/api/users/'.$other->username, $this->updateData($other))
            ->assertForbidden();

        $actor->is_admin = true;
        $actor->save();
        Passport::actingAs($actor);

        $this->putJson('/api/users/'.$other->username, $this->updateData($other))
            ->assertForbidden();
    }

    public function test_update_validates_unique_fields(): void
    {
        $actor = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($actor);

        $this->putJson('/api/users/'.$actor->username, $this->updateData($actor, [
            'username' => $other->username,
            'email' => $other->email,
            'current_password' => 'password',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['username', 'email']);
    }

    public function test_email_and_password_changes_require_current_password(): void
    {
        $actor = User::factory()->create();
        Passport::actingAs($actor);
        $data = $this->updateData($actor, [
            'email' => 'changed@example.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $this->putJson('/api/users/'.$actor->username, $data)
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson('/api/users/'.$actor->username, $data + ['current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');

        $this->putJson('/api/users/'.$actor->username, $data + ['current_password' => 'password'])
            ->assertOk()->assertJsonPath('data.email', 'changed@example.com')
            ->assertJsonMissingPath('data.password');

        $updated = $actor->fresh();
        $this->assertTrue(Hash::check('new-password', $updated->password));
        $this->assertNull($updated->email_verified_at);
    }
    private function createTurtle(User $owner, string $scientificName): \App\Models\Turtle
    {
        return $owner->turtles()->create([
            'name' => 'Черепаха',
            'scientific_name' => $scientificName,
            'category' => 'Пресноводная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Введение',
            'full_description' => 'Полное описание',
        ]);
    }

    public function test_user_api_includes_only_own_active_turtles_in_each_resource(): void
    {
        $actor = User::factory()->create();
        $owner = User::factory()->create();
        $first = $this->createTurtle($owner, 'Chelydra serpentina');
        $second = $this->createTurtle($owner, 'Trachemys scripta');
        $deleted = $this->createTurtle($owner, 'Chelonia mydas');
        $deleted->delete();
        $otherTurtle = $this->createTurtle($actor, 'Testudo graeca');

        Passport::actingAs($actor);

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('data.0.turtles_count', 1)
            ->assertJsonPath('data.0.turtles.0.id', $otherTurtle->id)
            ->assertJsonPath('data.1.turtles_count', 2)
            ->assertJsonCount(2, 'data.1.turtles')
            ->assertJsonPath('data.1.turtles.0.id', $first->id)
            ->assertJsonPath('data.1.turtles.1.id', $second->id);

        $this->getJson('/api/users/'.$owner->username)
            ->assertOk()
            ->assertJsonPath('data.turtles_count', 2)
            ->assertJsonCount(2, 'data.turtles')
            ->assertJsonPath('data.turtles.0.scientific_name', 'Chelydra serpentina')
            ->assertJsonPath('data.turtles.0.full_description', 'Полное описание')
            ->assertJsonPath('data.turtles.0.user.id', $owner->id)
            ->assertJsonMissingPath('data.turtles.0.user.email')
            ->assertJsonMissingPath('data.turtles.0.user.password');
    }

    public function test_update_response_includes_owned_turtles(): void
    {
        $actor = User::factory()->create();
        $turtle = $this->createTurtle($actor, 'Testudo graeca');

        Passport::actingAs($actor);

        $this->putJson('/api/users/'.$actor->username, $this->updateData($actor, [
            'name' => 'Обновлённое имя',
        ]))->assertOk()
            ->assertJsonPath('data.turtles_count', 1)
            ->assertJsonPath('data.turtles.0.id', $turtle->id)
            ->assertJsonPath('data.turtles.0.user.name', 'Обновлённое имя');
    }

    public function test_admin_user_catalog_also_contains_only_active_turtles(): void
    {
        $owner = User::factory()->create();
        $deleted = $this->createTurtle($owner, 'Chelonia mydas');
        $deleted->delete();

        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        Passport::actingAs($admin);

        $this->getJson('/api/users/'.$owner->username)
            ->assertOk()
            ->assertJsonPath('data.turtles_count', 0)
            ->assertJsonPath('data.turtles', []);
    }
}
