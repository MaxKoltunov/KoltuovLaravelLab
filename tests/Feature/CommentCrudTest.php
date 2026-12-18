<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class CommentCrudTest extends TestCase
{
    use RefreshDatabase;

    private function turtle(User $owner, string $scientificName = 'Chelonia mydas'): Turtle
    {
        return $owner->turtles()->create([
            'name' => 'Зелёная черепаха',
            'scientific_name' => $scientificName,
            'category' => 'Морская',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Введение',
            'full_description' => 'Подробное описание',
        ]);
    }

    private function comment(User $author, Turtle $turtle, string $text = 'Исходный комментарий'): Comment
    {
        $comment = new Comment(['text' => $text]);
        $comment->user()->associate($author);
        $turtle->comments()->save($comment);

        return $comment;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->is_admin = true;
        $admin->save();

        return $admin;
    }

    public function test_web_author_can_edit_comment_without_changing_its_relations(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $turtle = $this->turtle($owner);
        $otherTurtle = $this->turtle($owner, 'Testudo graeca');
        $comment = $this->comment($author, $turtle);

        $this->actingAs($author);
        $this->get(route('turtles.show', $turtle))->assertOk()
            ->assertSee(route('comments.edit', $comment));
        $this->get(route('comments.edit', $comment))->assertOk()
            ->assertSee($comment->text)->assertSee('Сохранить изменения');

        $this->put(route('comments.update', $comment), [
            'text' => 'Исправленный комментарий',
            'user_id' => $owner->id,
            'turtle_id' => $otherTurtle->id,
        ])->assertRedirect(route('turtles.show', $turtle).'#comment-'.$comment->id)
            ->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'id' => $comment->id,
            'user_id' => $author->id,
            'turtle_id' => $turtle->id,
            'text' => 'Исправленный комментарий',
        ]);

        $this->get(route('turtles.show', $turtle))->assertOk()
            ->assertSee('Исправленный комментарий');
    }

    public function test_web_guest_and_other_user_cannot_edit_or_delete_foreign_comment(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);

        $this->get(route('comments.edit', $comment))->assertRedirect(route('login'));
        $this->put(route('comments.update', $comment), ['text' => 'Гость'])
            ->assertRedirect(route('login'));

        $this->actingAs($other)->get(route('turtles.show', $turtle))->assertOk()
            ->assertDontSee(route('comments.edit', $comment));
        $this->get(route('comments.edit', $comment))->assertForbidden();
        $this->put(route('comments.update', $comment), ['text' => 'Чужой текст'])->assertForbidden();
        $this->delete(route('comments.destroy', $comment))->assertForbidden();

        $this->assertSame($comment->text, $comment->fresh()->text);
    }

    public function test_web_admin_can_edit_and_delete_foreign_comment(): void
    {
        $author = User::factory()->create();
        $admin = $this->admin();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);

        $this->actingAs($admin)->get(route('comments.edit', $comment))->assertOk();
        $this->put(route('comments.update', $comment), ['text' => 'Изменено администратором'])
            ->assertRedirect(route('turtles.show', $turtle).'#comment-'.$comment->id);
        $this->assertSame('Изменено администратором', $comment->fresh()->text);

        $this->delete(route('comments.destroy', $comment))
            ->assertRedirect(route('turtles.show', $turtle).'#comments');
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_web_comment_update_validates_text(): void
    {
        $author = User::factory()->create();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);

        $this->actingAs($author);
        foreach (['', '   ', ['not text'], str_repeat('a', 2001)] as $text) {
            $this->from(route('comments.edit', $comment))
                ->put(route('comments.update', $comment), ['text' => $text])
                ->assertRedirect(route('comments.edit', $comment))->assertSessionHasErrors('text');
        }

        $this->assertSame($comment->text, $comment->fresh()->text);
    }

    public function test_api_requires_token_for_all_comment_operations(): void
    {
        $author = User::factory()->create();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);
        $url = '/api/comments/'.$comment->id;

        $this->get('/api/comments')->assertUnauthorized();
        $this->get($url)->assertUnauthorized();
        $this->postJson('/api/comments', ['turtle_id' => $turtle->id, 'text' => 'Новый'])->assertUnauthorized();
        $this->putJson($url, ['text' => 'Новый'])->assertUnauthorized();
        $this->deleteJson($url)->assertUnauthorized();
    }

    public function test_api_author_can_create_read_update_and_delete_comment(): void
    {
        $owner = User::factory()->create();
        $author = User::factory()->create();
        $turtle = $this->turtle($owner);
        $otherTurtle = $this->turtle($owner, 'Testudo graeca');
        $otherComment = $this->comment($owner, $otherTurtle);
        Passport::actingAs($author);

        $response = $this->postJson('/api/comments', [
            'text' => 'Комментарий через API',
            'turtle_id' => $turtle->id,
            'user_id' => $owner->id,
        ])->assertCreated()
            ->assertJsonPath('data.user_id', $author->id)
            ->assertJsonPath('data.turtle_id', $turtle->id)
            ->assertJsonPath('data.text', 'Комментарий через API')
            ->assertJsonPath('data.is_friend', false)
            ->assertJsonMissingPath('data.user.email')
            ->assertJsonMissingPath('data.user.password');

        $id = $response->json('data.id');
        $url = '/api/comments/'.$id;
        $response->assertHeader('Location', route('api.comments.show', $id));

        $this->getJson('/api/comments')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $otherComment->id)
            ->assertJsonPath('data.1.id', $id);
        $this->getJson('/api/comments?turtle_id='.$turtle->id)
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', $id);

        $this->putJson($url, [
            'text' => 'Обновлённый комментарий',
            'user_id' => $owner->id,
            'turtle_id' => $otherTurtle->id,
        ])->assertOk()->assertJsonPath('data.text', 'Обновлённый комментарий')
            ->assertJsonPath('data.user_id', $author->id)
            ->assertJsonPath('data.turtle_id', $turtle->id);

        $this->assertDatabaseHas('comments', [
            'id' => $id,
            'text' => 'Обновлённый комментарий',
            'user_id' => $author->id,
            'turtle_id' => $turtle->id,
        ]);

        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->assertDatabaseMissing('comments', ['id' => $id]);
    }

    public function test_api_only_owner_or_admin_can_modify_foreign_comment(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $admin = $this->admin();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);
        $url = '/api/comments/'.$comment->id;

        Passport::actingAs($other);
        $this->getJson($url)->assertOk();
        $this->putJson($url, ['text' => 'Чужой текст'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->assertSame($comment->text, $comment->fresh()->text);

        Passport::actingAs($admin);
        $this->putJson($url, ['text' => 'Правка администратора'])
            ->assertOk()->assertJsonPath('data.text', 'Правка администратора')
            ->assertJsonPath('data.user_id', $author->id);
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseMissing('comments', ['id' => $comment->id]);
    }

    public function test_api_validates_text_and_turtle_id(): void
    {
        $author = User::factory()->create();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);
        Passport::actingAs($author);

        $this->postJson('/api/comments', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['text', 'turtle_id']);
        $this->postJson('/api/comments', ['text' => 'Текст', 'turtle_id' => 99999])
            ->assertUnprocessable()->assertJsonValidationErrors('turtle_id');
        $this->getJson('/api/comments?turtle_id=bad')->assertUnprocessable()
            ->assertJsonValidationErrors('turtle_id');

        foreach (['', '   ', ['not text'], str_repeat('a', 2001)] as $text) {
            $this->postJson('/api/comments', ['text' => $text, 'turtle_id' => $turtle->id])
                ->assertUnprocessable()->assertJsonValidationErrors('text');
            $this->putJson('/api/comments/'.$comment->id, ['text' => $text])
                ->assertUnprocessable()->assertJsonValidationErrors('text');
        }

        $this->assertDatabaseCount('comments', 1);
        $this->assertSame($comment->text, $comment->fresh()->text);
    }

    public function test_deleted_turtle_comments_are_hidden_and_not_editable(): void
    {
        $author = User::factory()->create();
        $admin = $this->admin();
        $turtle = $this->turtle($author);
        $comment = $this->comment($author, $turtle);
        $turtle->delete();
        $url = '/api/comments/'.$comment->id;

        Passport::actingAs($author);
        $this->getJson('/api/comments')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, ['text' => 'Новый'])->assertForbidden();
        $this->postJson('/api/comments', ['text' => 'Новый', 'turtle_id' => $turtle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('turtle_id');

        Passport::actingAs($admin);
        $this->getJson($url)->assertOk();
        $this->putJson($url, ['text' => 'Новый'])->assertForbidden();
        $this->postJson('/api/comments', ['text' => 'Новый', 'turtle_id' => $turtle->id])
            ->assertUnprocessable()->assertJsonValidationErrors('turtle_id');

        $this->actingAs($admin, 'web')->get(route('turtles.show', $turtle))->assertOk()
            ->assertDontSee(route('comments.edit', $comment));
        $this->get(route('comments.edit', $comment))->assertForbidden();
        $this->assertSame($comment->text, $comment->fresh()->text);
    }

    public function test_web_and_api_share_the_same_comments(): void
    {
        $author = User::factory()->create();
        $turtle = $this->turtle($author);

        $this->actingAs($author, 'web')->post(route('comments.store', $turtle), [
            'text' => 'Добавлено на сайте',
        ])->assertRedirect();
        $comment = $turtle->comments()->firstOrFail();

        Passport::actingAs($author);
        $this->getJson('/api/comments/'.$comment->id)->assertOk()
            ->assertJsonPath('data.text', 'Добавлено на сайте');
        $this->putJson('/api/comments/'.$comment->id, ['text' => 'Изменено через API'])->assertOk();

        $this->actingAs($author, 'web')->get(route('turtles.show', $turtle))
            ->assertOk()->assertSee('Изменено через API');

        $this->delete(route('comments.destroy', $comment))->assertRedirect();

        Passport::actingAs($author);
        $this->getJson('/api/comments/'.$comment->id)->assertNotFound();
    }
}
