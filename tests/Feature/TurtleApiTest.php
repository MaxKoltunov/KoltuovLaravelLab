<?php

namespace Tests\Feature;

use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TurtleApiTest extends TestCase
{
    use RefreshDatabase;

    private function createTurtle(User $owner, string $scientificName = 'Chelydra serpentina'): Turtle
    {
        return $owner->turtles()->create([
            'name' => 'Каймановая черепаха',
            'scientific_name' => $scientificName,
            'category' => 'Пресноводная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Введение о виде',
            'full_description' => 'Подробное описание',
            'image_path' => 'images/turtle.jpg',
            'catalogued_at' => '2026-10-28',
        ]);
    }

    public function test_guest_cannot_read_turtles_via_api(): void
    {
        $turtle = $this->createTurtle(User::factory()->create());

        $this->get('/api/turtles')->assertUnauthorized();
        $this->get('/api/turtles/'.$turtle->id)->assertUnauthorized();
    }

    public function test_authenticated_user_can_list_active_turtles(): void
    {
        $owner = User::factory()->create();
        $active = $this->createTurtle($owner);
        $deleted = $this->createTurtle($owner, 'Chelonia mydas');
        $deleted->delete();

        Passport::actingAs(User::factory()->create());

        $this->getJson('/api/turtles')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.user.username', $owner->username)
            ->assertJsonMissingPath('data.0.user.email')
            ->assertJsonMissingPath('data.0.user.password');
    }

    public function test_authenticated_user_can_read_turtle_details(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->createTurtle($owner);

        Passport::actingAs(User::factory()->create());

        $this->get('/api/turtles/'.$turtle->id)
            ->assertOk()
            ->assertJsonPath('data.id', $turtle->id)
            ->assertJsonPath('data.scientific_name', $turtle->scientific_name)
            ->assertJsonPath('data.full_description', $turtle->full_description)
            ->assertJsonPath('data.catalogued_at', '2026-10-28')
            ->assertJsonPath('data.image_url', asset('storage/images/turtle.jpg'))
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.user.id', $owner->id);
    }

    public function test_unknown_and_deleted_turtles_are_not_visible_to_regular_user(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->createTurtle($owner);
        $turtle->delete();

        Passport::actingAs($owner);

        $this->get('/api/turtles/'.$turtle->id)->assertNotFound();
        $this->get('/api/turtles/999999')->assertNotFound();
    }

    public function test_admin_can_read_deleted_turtle_by_id_but_not_in_catalog(): void
    {
        $turtle = $this->createTurtle(User::factory()->create());
        $turtle->delete();
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        Passport::actingAs($admin);

        $this->getJson('/api/turtles')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/turtles/'.$turtle->id)
            ->assertOk()
            ->assertJsonPath('data.id', $turtle->id)
            ->assertJsonPath('data.deleted_at', $turtle->deleted_at->toISOString());
    }
}
