<?php

namespace Tests\Feature;

use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TurtleBulkTrashTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    private function turtle(User $owner, string $latin): Turtle
    {
        return $owner->turtles()->create([
            'name' => 'Черепаха ' . $latin,
            'scientific_name' => 'Testudo ' . $latin,
            'category' => 'Сухопутная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Вводное описание',
            'full_description' => 'Подробное описание',
        ]);
    }

    public function test_trash_uses_russian_titled_confirmation_modal(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->turtle($owner, 'Alpha');
        $turtle->delete();

        $this->actingAs($this->admin());

        $this->get(route('turtles.trash'))
            ->assertOk()
            ->assertSee('id="confirmationModalTitle">Предупреждение', false)
            ->assertSee('id="confirmationModalMessage">Вы уверены?', false)
            ->assertSee('name="action" value="restore_all" data-confirm="Вы уверены?"', false)
            ->assertSee('name="action" value="delete_all" data-confirm="Вы уверены?"', false)
            ->assertSee('name="action" value="delete_selected" data-confirm="Вы уверены?"', false);

        $this->get(route('turtles.show', $turtle))
            ->assertOk()
            ->assertSee('data-confirm="Вы уверены?"', false);
    }

    public function test_admin_sees_selection_and_all_four_actions_in_trash(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->turtle($owner, 'Alpha');
        $turtle->delete();

        $this->actingAs($this->admin())
            ->get(route('turtles.trash'))
            ->assertOk()
            ->assertSee('data-trash-management', false)
            ->assertSee('data-trash-select-all', false)
            ->assertSee('name="ids[]"', false)
            ->assertSee('value="' . $turtle->id . '"', false)
            ->assertSee('value="restore_selected"', false)
            ->assertSee('value="delete_selected"', false)
            ->assertSee('value="restore_all"', false)
            ->assertSee('value="delete_all"', false);
    }

    public function test_admin_can_restore_only_selected_deleted_turtles(): void
    {
        $owner = User::factory()->create();
        $one = $this->turtle($owner, 'Alpha');
        $two = $this->turtle($owner, 'Beta');
        $one->delete();
        $two->delete();

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), [
                'action' => 'restore_selected',
                'ids' => [$one->id],
            ])
            ->assertRedirect(route('turtles.trash'));

        $this->assertNotSoftDeleted($one);
        $this->assertSoftDeleted($two);
    }

    public function test_admin_can_force_delete_only_selected_deleted_turtles(): void
    {
        $owner = User::factory()->create();
        $one = $this->turtle($owner, 'Alpha');
        $two = $this->turtle($owner, 'Beta');
        $active = $this->turtle($owner, 'Gamma');
        $one->delete();
        $two->delete();

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), [
                'action' => 'delete_selected',
                'ids' => [$one->id],
            ])
            ->assertRedirect(route('turtles.trash'));

        $this->assertDatabaseMissing('turtles', ['id' => $one->id]);
        $this->assertSoftDeleted($two);
        $this->assertNotSoftDeleted($active);
    }

    public function test_admin_can_restore_all_deleted_turtles(): void
    {
        $owner = User::factory()->create();
        $one = $this->turtle($owner, 'Alpha');
        $two = $this->turtle($owner, 'Beta');
        $one->delete();
        $two->delete();

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), ['action' => 'restore_all'])
            ->assertRedirect(route('turtles.trash'));

        $this->assertNotSoftDeleted($one);
        $this->assertNotSoftDeleted($two);
    }

    public function test_admin_can_force_delete_all_deleted_turtles_without_touching_active(): void
    {
        $owner = User::factory()->create();
        $one = $this->turtle($owner, 'Alpha');
        $two = $this->turtle($owner, 'Beta');
        $active = $this->turtle($owner, 'Gamma');
        $one->delete();
        $two->delete();

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), ['action' => 'delete_all'])
            ->assertRedirect(route('turtles.trash'));

        $this->assertDatabaseMissing('turtles', ['id' => $one->id]);
        $this->assertDatabaseMissing('turtles', ['id' => $two->id]);
        $this->assertDatabaseHas('turtles', ['id' => $active->id, 'deleted_at' => null]);
    }

    public function test_selection_must_not_include_active_or_missing_records(): void
    {
        $owner = User::factory()->create();
        $deleted = $this->turtle($owner, 'Alpha');
        $active = $this->turtle($owner, 'Beta');
        $deleted->delete();

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), [
                'action' => 'delete_selected',
                'ids' => [$deleted->id, $active->id],
            ])
            ->assertSessionHasErrors('ids');

        $this->assertSoftDeleted($deleted);
        $this->assertNotSoftDeleted($active);
    }

    public function test_selected_actions_require_at_least_one_id(): void
    {
        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), ['action' => 'delete_selected'])
            ->assertSessionHasErrors('ids');
    }

    public function test_ordinary_user_and_guest_cannot_manage_bulk_trash(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('turtles.trash.bulk'), ['action' => 'delete_all'])
            ->assertForbidden();

        auth()->logout();

        $this->post(route('turtles.trash.bulk'), ['action' => 'restore_all'])
            ->assertRedirect(route('login'));
    }

    public function test_conflicting_names_are_skipped_while_other_turtles_restore(): void
    {
        $owner = User::factory()->create();
        $duplicate = $this->turtle($owner, 'Alpha');
        $restorable = $this->turtle($owner, 'Beta');
        $duplicate->delete();
        $restorable->delete();
        $this->turtle($owner, 'Alpha');

        $this->actingAs($this->admin())
            ->post(route('turtles.trash.bulk'), ['action' => 'restore_all'])
            ->assertRedirect(route('turtles.trash'))
            ->assertSessionHas('warning');

        $this->assertSoftDeleted($duplicate);
        $this->assertNotSoftDeleted($restorable);
    }
}
