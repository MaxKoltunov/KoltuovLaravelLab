<?php

namespace Tests\Feature;

use App\Models\Turtle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TurtleNameValidationTest extends TestCase
{
    use RefreshDatabase;

    private function validData(): array
    {
        return [
            'name' => 'Зелёная черепаха',
            'scientific_name' => 'Testudo graeca',
            'category' => 'Сухопутная',
            'short_description' => 'Краткое описание',
            'intro_description' => 'Вводное описание',
            'full_description' => 'Подробное описание',
        ];
    }

    public function test_both_forms_have_browser_validation_patterns(): void
    {
        $turtle = Turtle::create($this->validData());

        foreach ([route('turtles.create'), route('turtles.edit', $turtle)] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('pattern="[А-Яа-яЁё]+( [А-Яа-яЁё]+)*"', false)
                ->assertSee('pattern="[A-Za-z]+( [A-Za-z]+)*"', false)
                ->assertSee('data-allowed-alphabet="cyrillic"', false)
                ->assertSee('data-allowed-alphabet="latin"', false);
        }
    }

    public function test_create_rejects_digits_and_wrong_alphabet(): void
    {
        $invalid = [
            ['name' => 'Зелёная 123', 'field' => 'name'],
            ['name' => 'Sea Turtle', 'field' => 'name'],
            ['name' => 'Зелёная Turtle', 'field' => 'name'],
            ['scientific_name' => 'Testudo 123', 'field' => 'scientific_name'],
            ['scientific_name' => 'Тестудо граека', 'field' => 'scientific_name'],
            ['scientific_name' => 'Testudo graeca2', 'field' => 'scientific_name'],
        ];

        foreach ($invalid as $case) {
            $field = $case['field'];
            $data = $this->validData();
            $data[$field] = $case[$field];

            $this->post(route('turtles.store'), $data)
                ->assertSessionHasErrors($field);
        }

        $this->assertDatabaseCount('turtles', 0);
    }

    public function test_edit_rejects_digits_and_wrong_alphabet_without_changing_record(): void
    {
        $turtle = Turtle::create($this->validData());

        foreach ([
            ['name', 'Морская 123'],
            ['name', 'Sea turtle'],
            ['scientific_name', 'Testudo 55'],
            ['scientific_name', 'Тестудо граека'],
        ] as [$field, $invalidValue]) {
            $data = $this->validData();
            $data[$field] = $invalidValue;

            $this->put(route('turtles.update', $turtle), $data)
                ->assertSessionHasErrors($field);
        }

        $turtle->refresh();
        $this->assertSame('Зелёная черепаха', $turtle->name);
        $this->assertSame('Testudo graeca', $turtle->scientific_name);
        $this->assertDatabaseCount('turtles', 1);
    }

    public function test_valid_names_with_spaces_are_accepted(): void
    {
        $this->post(route('turtles.store'), $this->validData())
            ->assertSessionHasNoErrors();

        $turtle = Turtle::where('scientific_name', 'Testudo graeca')->firstOrFail();

        $this->put(route('turtles.update', $turtle), array_merge(
            $this->validData(),
            ['name' => 'Греческая черепаха']
        ))->assertSessionHasNoErrors();

        $this->assertSame('Греческая черепаха', $turtle->fresh()->name);
    }
}
