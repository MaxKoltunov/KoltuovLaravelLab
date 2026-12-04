<?php

namespace App\Http\Requests;

use App\Models\Turtle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TurtleRequest extends FormRequest
{
    // Проверяем доступ до валидации и обработки загруженных файлов.
    public function authorize(): bool
    {
        $turtle = $this->route('turtle');

        return $turtle instanceof Turtle
            ? Gate::allows('turtles.update', $turtle)
            : Gate::allows('turtles.create');
    }

    public function rules(): array
    {
        $scientificName = Rule::unique('turtles', 'scientific_name')->withoutTrashed();

        // При редактировании собственное название не считается дубликатом.
        $turtle = $this->route('turtle');
        if ($turtle instanceof Turtle) {
            $scientificName->ignore($turtle->getKey());
        }

        return [
            'name' => ['required', 'string', 'max:255', 'regex:/\A[А-Яа-яЁё]+(?: [А-Яа-яЁё]+)*\z/u'],
            'scientific_name' => [
                'required', 'string', 'max:255', 'regex:/\A[A-Za-z]+(?: [A-Za-z]+)*\z/',
                $scientificName,
            ],
            'category' => ['required', Rule::in(['Морская', 'Пресноводная', 'Сухопутная'])],
            'short_description' => ['required', 'string', 'max:2000', 'regex:/\\A[\\p{L}\\p{N}]/u'],
            'intro_description' => ['required', 'string', 'max:5000', 'regex:/\\A[\\p{L}\\p{N}]/u'],
            'full_description' => ['required', 'string', 'max:10000', 'regex:/\\A[\\p{L}\\p{N}]/u'],
            'catalogued_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Название черепахи может содержать только русские буквы и пробелы, без цифр.',
            'scientific_name.regex' => 'Латинское название может содержать только латинские буквы и пробелы, без цифр.',
            'scientific_name.unique' => 'Черепаха с таким латинским названием уже существует.',
            'catalogued_at.date_format' => 'Укажите корректную дату.',
            'catalogued_at.before_or_equal' => 'Дата добавления не может быть позже сегодняшнего дня.',
            'short_description.regex' => 'Описание должно начинаться с буквы или цифры.',
            'intro_description.regex' => 'Описание должно начинаться с буквы или цифры.',
            'full_description.regex' => 'Описание должно начинаться с буквы или цифры.',
            'image.image' => 'Выберите файл изображения.',
            'image.mimes' => 'Допустимы только JPG, PNG и WebP.',
            'image.max' => 'Размер изображения не должен превышать 5 МБ.',
        ];
    }
}
