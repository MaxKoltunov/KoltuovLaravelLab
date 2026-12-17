<?php

namespace Tests\Feature;

use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class TurtleApiWriteTest extends TestCase
{
    use RefreshDatabase;

    private function validData(array $changes = []): array
    {
        return array_replace([
            'name' => 'Греческая черепаха',
            'scientific_name' => 'Testudo graeca',
            'category' => 'Сухопутная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Введение о виде',
            'full_description' => 'Подробное описание',
            'catalogued_at' => '2026-10-28',
        ], $changes);
    }

    private function createTurtle(User $owner, array $changes = []): Turtle
    {
        return $owner->turtles()->create($this->validData($changes));
    }

    public function test_guest_cannot_create_or_update_turtles(): void
    {
        $turtle = $this->createTurtle(User::factory()->create());

        $this->postJson('/api/turtles', $this->validData())->assertUnauthorized();
        $this->putJson('/api/turtles/'.$turtle->id, $this->validData())->assertUnauthorized();
    }

    public function test_user_can_create_turtle_and_cannot_assign_another_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($user);

        $response = $this->postJson('/api/turtles', $this->validData([
            'user_id' => $other->id,
            'image_path' => 'untrusted/path.jpg',
            'deleted_at' => now()->toDateTimeString(),
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.scientific_name', 'Testudo graeca')
            ->assertJsonPath('data.image_path', null)
            ->assertJsonPath('data.deleted_at', null);

        $id = $response->json('data.id');
        $response->assertHeader('Location', route('api.turtles.show', $id));
        $this->assertDatabaseHas('turtles', ['id' => $id, 'user_id' => $user->id]);
        $this->getJson('/api/turtles/'.$id)->assertOk()->assertJsonPath('data.id', $id);
    }

    public function test_create_validates_required_fields_and_names(): void
    {
        Passport::actingAs(User::factory()->create());

        // Даже без Accept ошибки должны быть в JSON.
        $this->post('/api/turtles', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name', 'scientific_name', 'category',
                'short_description', 'intro_description', 'full_description',
            ]);

        $this->postJson('/api/turtles', $this->validData([
            'name' => 'Черепаха 123',
            'scientific_name' => 'Testudo 123',
            'category' => 'Неизвестная',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'name', 'scientific_name', 'category',
        ]);

        $this->assertDatabaseCount('turtles', 0);
    }

    public function test_create_rejects_duplicate_scientific_name(): void
    {
        $owner = User::factory()->create();
        $this->createTurtle($owner);
        Passport::actingAs(User::factory()->create());

        $this->postJson('/api/turtles', $this->validData())
            ->assertUnprocessable()->assertJsonValidationErrors('scientific_name');
        $this->assertDatabaseCount('turtles', 1);
    }

    public function test_owner_can_update_turtle_without_changing_owner_or_image(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $turtle = $this->createTurtle($owner, ['image_path' => 'images/turtle.jpg']);
        Passport::actingAs($owner);

        $this->putJson('/api/turtles/'.$turtle->id, $this->validData([
            'name' => 'Обновлённая черепаха',
            'user_id' => $other->id,
            'image_path' => 'untrusted/path.jpg',
        ]))->assertOk()
            ->assertJsonPath('data.name', 'Обновлённая черепаха')
            ->assertJsonPath('data.user_id', $owner->id)
            ->assertJsonPath('data.image_path', 'images/turtle.jpg');

        $this->assertDatabaseCount('turtles', 1);
        $this->assertSame('Обновлённая черепаха', $turtle->fresh()->name);
    }

    public function test_update_rejects_duplicate_scientific_name_and_missing_fields(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->createTurtle($owner);
        $other = $this->createTurtle($owner, ['scientific_name' => 'Chelonia mydas']);
        Passport::actingAs($owner);

        $this->putJson('/api/turtles/'.$turtle->id, $this->validData([
            'scientific_name' => $other->scientific_name,
        ]))->assertUnprocessable()->assertJsonValidationErrors('scientific_name');

        $this->putJson('/api/turtles/'.$turtle->id, [])
            ->assertUnprocessable()->assertJsonValidationErrors('name');

        $this->assertSame('Testudo graeca', $turtle->fresh()->scientific_name);
    }

    public function test_regular_user_cannot_update_another_users_turtle(): void
    {
        $turtle = $this->createTurtle(User::factory()->create());
        Passport::actingAs(User::factory()->create());

        $this->putJson('/api/turtles/'.$turtle->id, $this->validData([
            'name' => 'Чужое изменение',
        ]))->assertForbidden();
        $this->assertSame('Греческая черепаха', $turtle->fresh()->name);
    }

    public function test_admin_can_update_another_users_turtle(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->createTurtle($owner);
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        Passport::actingAs($admin);

        $this->putJson('/api/turtles/'.$turtle->id, $this->validData([
            'name' => 'Изменённая черепаха',
        ]))->assertOk()->assertJsonPath('data.user_id', $owner->id);
        $this->assertSame('Изменённая черепаха', $turtle->fresh()->name);
    }

    public function test_deleted_and_missing_turtles_cannot_be_updated_even_by_admin(): void
    {
        $turtle = $this->createTurtle(User::factory()->create());
        $turtle->delete();
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();
        Passport::actingAs($admin);

        $this->putJson('/api/turtles/'.$turtle->id, $this->validData())->assertNotFound();
        $this->putJson('/api/turtles/999999', $this->validData())->assertNotFound();
        $this->assertSoftDeleted($turtle);
    }

    public function test_invalid_uploaded_file_is_rejected(): void
    {
        Passport::actingAs(User::factory()->create());

        $this->post('/api/turtles', $this->validData([
            'image' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain'),
        ]))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->assertDatabaseCount('turtles', 0);
    }

    public function test_image_can_be_uploaded_and_replaced_using_multipart(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('Включите GD для обработки изображений.');
        }

        Storage::fake('public');
        Passport::actingAs(User::factory()->create());

        $response = $this->post('/api/turtles', $this->validData([
            'image' => UploadedFile::fake()->image('turtle.jpg', 1600, 1000),
        ]))->assertCreated();

        $id = $response->json('data.id');
        $oldPath = $response->json('data.image_path');
        Storage::disk('public')->assertExists($oldPath);

        $updated = $this->post('/api/turtles/'.$id, $this->validData([
            '_method' => 'PUT',
            'image' => UploadedFile::fake()->image('new-turtle.jpg'),
        ]))->assertOk();

        $newPath = $updated->json('data.image_path');
        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('public')->assertExists($newPath);
    }
}
