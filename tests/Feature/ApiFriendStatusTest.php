<?php

namespace Tests\Feature;

use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ApiFriendStatusTest extends TestCase
{
    use RefreshDatabase;

    private function turtleData(string $scientificName): array
    {
        return [
            'name' => 'Черепаха',
            'scientific_name' => $scientificName,
            'category' => 'Пресноводная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Введение',
            'full_description' => 'Полное описание',
        ];
    }

    private function turtle(User $owner, string $scientificName): Turtle
    {
        return $owner->turtles()->create($this->turtleData($scientificName));
    }

    private function befriend(User $actor, User $friend): void
    {
        $actor->friends()->attach($friend->id);
        $friend->friends()->attach($actor->id);
    }

    public function test_friend_status_in_turtle_and_user_resources(): void
    {
        $actor = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $own = $this->turtle($actor, 'Testudo graeca');
        $friends = $this->turtle($friend, 'Chelydra serpentina');
        $foreign = $this->turtle($stranger, 'Chelonia mydas');
        $this->befriend($actor, $friend);

        Passport::actingAs($actor);

        $this->getJson('/api/turtles')
            ->assertOk()
            ->assertJsonPath('data.0.is_friend', false)
            ->assertJsonPath('data.1.is_friend', true)
            ->assertJsonPath('data.2.is_friend', false);

        foreach ([[$own, false], [$friends, true], [$foreign, false]] as [$turtle, $expected]) {
            $this->getJson('/api/turtles/'.$turtle->id)
                ->assertOk()->assertJsonPath('data.is_friend', $expected);
        }

        $this->getJson('/api/users')
            ->assertOk()
            ->assertJsonPath('data.0.is_friend', false)
            ->assertJsonPath('data.0.turtles.0.is_friend', false)
            ->assertJsonPath('data.1.is_friend', true)
            ->assertJsonPath('data.1.turtles.0.is_friend', true)
            ->assertJsonPath('data.2.is_friend', false)
            ->assertJsonPath('data.2.turtles.0.is_friend', false);

        $this->getJson('/api/users/'.$friend->username)
            ->assertOk()->assertJsonPath('data.is_friend', true)
            ->assertJsonPath('data.turtles.0.is_friend', true);
    }

    public function test_friend_status_changes_with_authenticated_user_and_friendship(): void
    {
        $actor = User::factory()->create();
        $friend = User::factory()->create();
        $stranger = User::factory()->create();
        $turtle = $this->turtle($friend, 'Chelydra serpentina');
        $this->befriend($actor, $friend);

        Passport::actingAs($actor);
        $this->getJson('/api/turtles/'.$turtle->id)->assertJsonPath('data.is_friend', true);

        Passport::actingAs($stranger);
        $this->getJson('/api/turtles/'.$turtle->id)->assertJsonPath('data.is_friend', false);

        Passport::actingAs($actor);
        $actor->friends()->detach($friend->id);
        $friend->friends()->detach($actor->id);

        $this->getJson('/api/turtles/'.$turtle->id)->assertJsonPath('data.is_friend', false);
        $this->getJson('/api/users/'.$friend->username)->assertJsonPath('data.is_friend', false);
    }

    public function test_write_responses_report_friend_status_without_trusting_input(): void
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        $friend = User::factory()->create();
        $turtle = $this->turtle($friend, 'Chelydra serpentina');
        $this->befriend($admin, $friend);

        Passport::actingAs($admin);

        $this->postJson('/api/turtles', $this->turtleData('Testudo graeca') + ['is_friend' => true])
            ->assertCreated()->assertJsonPath('data.is_friend', false);

        $this->putJson('/api/turtles/'.$turtle->id, $this->turtleData('Chelydra serpentina') + ['is_friend' => false])
            ->assertOk()->assertJsonPath('data.is_friend', true);

        $this->postJson('/api/users', [
            'name' => 'Новый пользователь',
            'username' => 'new_friend_test',
            'email' => 'new_friend_test@example.com',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
            'is_friend' => true,
        ])->assertCreated()->assertJsonPath('data.is_friend', false);

        $this->putJson('/api/users/'.$admin->username, [
            'name' => $admin->name,
            'username' => $admin->username,
            'email' => $admin->email,
            'is_friend' => true,
        ])->assertOk()->assertJsonPath('data.is_friend', false);
    }

    public function test_nested_resources_query_friendship_only_once_per_request(): void
    {
        $actor = User::factory()->create();
        $friend = User::factory()->create();
        $this->befriend($actor, $friend);
        $this->turtle($friend, 'Chelydra serpentina');
        $this->turtle($friend, 'Chelonia mydas');

        Passport::actingAs($actor);

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->getJson('/api/users')->assertOk();
            $queries = collect(DB::getQueryLog())->filter(
                fn (array $query): bool => str_contains(strtolower($query['query']), 'friendships')
            );
            $this->assertCount(1, $queries);
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }
}
