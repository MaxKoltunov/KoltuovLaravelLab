<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommentDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function turtle(User $owner): Turtle
    {
        return $owner->turtles()->create([
            'name' => 'Зелёная черепаха',
            'scientific_name' => 'Chelonia mydas',
            'category' => 'Морская',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Вводное описание',
            'full_description' => 'Подробное описание',
        ]);
    }

    private function comment(Turtle $turtle, User $author): Comment
    {
        $comment = new Comment(['text' => 'Комментарий для удаления']);
        $comment->user()->associate($author);

        return $turtle->comments()->save($comment);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_author_can_delete_own_comment_on_another_users_turtle(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $author);

        $this->actingAs($author)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('turtles.show', $turtle).'#comments')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_admin_can_delete_any_users_comment(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $author);

        $this->actingAs($this->admin())
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('turtles.show', $turtle).'#comments');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_other_users_cannot_delete_someone_elses_comment(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $stranger = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $author);

        // Даже владелец черепахи не может удалить чужой комментарий,
        // если он не является администратором.
        $this->actingAs($owner)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->delete(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_guest_cannot_delete_comment(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $owner);

        $this->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('login'));

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
    }

    public function test_delete_button_is_visible_only_to_author_and_admin(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $other = User::factory()->create();
        $admin = $this->admin();

        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $author);

        $buttonUrl = route('comments.destroy', $comment);

        $this->actingAs($author)->get(route('turtles.show', $turtle))
            ->assertOk()
            ->assertSee($buttonUrl)
            ->assertSee('aria-label="Удалить комментарий"', false)
            ->assertSee('btn btn-sm btn-outline-danger py-0 px-2 small', false)
            ->assertSee('class="row g-2 align-items-start"', false)
            ->assertSee('class="col-auto text-end"', false)
            ->assertSee('class="mt-2 mb-0 text-break"', false)
            ->assertSee('data-confirm="Вы уверены?"', false);

        $this->actingAs($admin)->get(route('turtles.show', $turtle))
            ->assertOk()
            ->assertSee($buttonUrl);

        $this->actingAs($owner)->get(route('turtles.show', $turtle))
            ->assertOk()
            ->assertDontSee($buttonUrl);

        $this->actingAs($other)->get(route('turtles.show', $turtle))
            ->assertOk()
            ->assertDontSee($buttonUrl);

        auth()->logout();
        $this->get(route('turtles.show', $turtle))->assertOk()
            ->assertDontSee($buttonUrl);
    }

    public function test_admin_can_delete_comment_on_soft_deleted_turtle(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $owner);
        $turtle->delete();

        $this->actingAs($this->admin())
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('turtles.show', $turtle).'#comments');

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_author_can_delete_comment_on_soft_deleted_turtle_without_inaccessible_redirect(): void
    {
        $owner = User::factory()->create();
        $turtle = $this->turtle($owner);
        $comment = $this->comment($turtle, $owner);
        $turtle->delete();

        $this->actingAs($owner)
            ->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('turtles.index'));

        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }
}
