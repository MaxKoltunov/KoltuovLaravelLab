<?php

namespace Tests\Feature;

use App\Models\Turtle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TurtleFormValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    private function validData(): array
    {
        return [
            'name' => 'Зелёная черепаха',
            'scientific_name' => 'Chelonia mydas',
            'category' => 'Морская',
            'short_description' => 'Описание короткое.',
            'intro_description' => 'Описание вводное.',
            'full_description' => 'Описание подробное.',
            'catalogued_at' => today()->toDateString(),
        ];
    }

    public function test_description_fields_have_correct_character_limits_and_counters(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        foreach ([route('turtles.create'), route('turtles.edit', $turtle)] as $url) {
            $response = $this->get($url)->assertOk();

            foreach ([
                'short_description' => 2000,
                'intro_description' => 5000,
                'full_description' => 10000,
            ] as $field => $limit) {
                $response->assertSee('maxlength="' . $limit . '"', false)
                    ->assertSee('data-description-counter="' . $field . '"', false);
            }
        }
    }

    public function test_description_maximum_length_is_enforced_on_create_and_edit(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        foreach ([
            'short_description' => 2000,
            'intro_description' => 5000,
            'full_description' => 10000,
        ] as $field => $limit) {
            // Начинается с буквы, поэтому проверяется именно ограничение длины.
            $invalid = array_merge($this->validData(), [
                'scientific_name' => 'Testudo graeca',
                $field => str_repeat('А', $limit + 1),
            ]);

            $this->post(route('turtles.store'), $invalid)
                ->assertSessionHasErrors($field);

            $this->put(route('turtles.update', $turtle), $invalid)
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('turtles', 1);
    }

    public function test_both_forms_enable_blur_validation(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        foreach ([route('turtles.create'), route('turtles.edit', $turtle)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('data-turtle-form="true"', false)
                ->assertSee('data-check-url=', false)
                ->assertSee('data-description-start="true"', false)
                ->assertSee('max="' . today()->toDateString() . '"', false);
        }
    }

    public function test_scientific_name_availability_checks_active_records_and_current_edit(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        $endpoint = route('turtles.check-scientific-name');
        $this->getJson($endpoint . '?scientific_name=Chelonia%20mydas')
            ->assertOk()->assertJson(['available' => false]);

        $this->getJson(route('turtles.check-scientific-name', $turtle) . '?scientific_name=Chelonia%20mydas')
            ->assertOk()->assertJson(['available' => true]);

        $this->getJson($endpoint . '?scientific_name=Testudo%20graeca')
            ->assertOk()->assertJson(['available' => true]);

        $turtle->delete();
        $this->getJson($endpoint . '?scientific_name=Chelonia%20mydas')
            ->assertOk()->assertJson(['available' => true]);
    }

    public function test_scientific_name_availability_requires_correct_permissions(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser);
        $this->getJson(route('turtles.check-scientific-name', $turtle) . '?scientific_name=Chelonia%20mydas')
            ->assertForbidden();

        auth()->logout();
        $this->get(route('turtles.check-scientific-name'))
            ->assertRedirect(route('login'));
    }

    public function test_scientific_name_availability_validates_query(): void
    {
        $this->getJson(route('turtles.check-scientific-name') . '?scientific_name=123')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scientific_name');
    }

    public function test_create_and_update_reject_future_and_invalid_dates(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        foreach ([today()->addDay()->toDateString(), '2026-02-31'] as $date) {
            $invalid = array_merge($this->validData(), [
                'scientific_name' => 'Testudo graeca',
                'catalogued_at' => $date,
            ]);

            $this->post(route('turtles.store'), $invalid)
                ->assertSessionHasErrors('catalogued_at');

            $this->put(route('turtles.update', $turtle), $invalid)
                ->assertSessionHasErrors('catalogued_at');
        }

        $this->assertDatabaseCount('turtles', 1);
    }

    public function test_all_three_descriptions_reject_special_characters_on_create_and_edit(): void
    {
        $turtle = auth()->user()->turtles()->create($this->validData());

        foreach (['short_description', 'intro_description', 'full_description'] as $field) {
            foreach (['!Описание', '#Описание', '— Начало'] as $description) {
                $invalid = array_merge($this->validData(), [
                    'scientific_name' => 'Testudo graeca',
                    $field => $description,
                ]);

                $this->post(route('turtles.store'), $invalid)
                    ->assertSessionHasErrors($field);

                $this->put(route('turtles.update', $turtle), $invalid)
                    ->assertSessionHasErrors($field);
            }
        }

        $this->assertDatabaseCount('turtles', 1);
        $this->assertSame('Описание короткое.', $turtle->fresh()->short_description);
    }

    public function test_description_can_start_with_a_letter_or_number_and_date_can_be_blank(): void
    {
        $data = array_merge($this->validData(), [
            'short_description' => '1 вид черепах.',
            'intro_description' => 'Turtle — животное.',
            'full_description' => 'Черепаха: подробное описание.',
            'catalogued_at' => '',
        ]);

        $this->post(route('turtles.store'), $data)->assertSessionHasNoErrors();

        $turtle = Turtle::where('scientific_name', 'Chelonia mydas')->firstOrFail();
        $this->assertNull($turtle->catalogued_at);
    }
}
