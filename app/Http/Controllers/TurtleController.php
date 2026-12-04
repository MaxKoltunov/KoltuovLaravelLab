<?php

namespace App\Http\Controllers;

use App\Models\Turtle;
use App\Services\TurtleImageService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TurtleController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        // Получаем все неудалённые записи из SQLite
        $turtles = Turtle::orderBy('id')->get();

        // Передаём данные в Blade-представление
        return view('welcome', compact('turtles'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('turtles.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TurtleImageService $images)
    {
        // Серверная валидация обязательна, даже если форма проверяется браузером.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/\A[А-Яа-яЁё]+(?: [А-Яа-яЁё]+)*\z/u'],
            'scientific_name' => [
                'required', 'string', 'max:255', 'regex:/\A[A-Za-z]+(?: [A-Za-z]+)*\z/',
                Rule::unique('turtles', 'scientific_name')->withoutTrashed(),
            ],
            'category' => ['required', Rule::in(['Морская', 'Пресноводная', 'Сухопутная'])],
            'short_description' => ['required', 'string', 'max:2000'],
            'intro_description' => ['required', 'string', 'max:5000'],
            'full_description' => ['required', 'string', 'max:10000'],
            'catalogued_at' => ['nullable', 'date_format:Y-m-d'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'name.regex' => 'Название черепахи может содержать только русские буквы и пробелы, без цифр.',
            'scientific_name.regex' => 'Латинское название может содержать только латинские буквы и пробелы, без цифр.',
            'scientific_name.unique' => 'Черепаха с таким латинским названием уже существует.',
            'image.image' => 'Выберите файл изображения.',
            'image.mimes' => 'Допустимы только JPG, PNG и WebP.',
            'image.max' => 'Размер изображения не должен превышать 5 МБ.',
        ]);

        // Перед сохранением файл уменьшается на сервере. В БД остаётся только путь.
        unset($validated['image']);
        if ($request->hasFile('image')) {
            $validated['image_path'] = $images->store($request->file('image'));
        }

        $turtle = Turtle::create($validated);

        return redirect()
            ->route('turtles.show', $turtle)
            ->with('success', 'Черепаха успешно добавлена в каталог.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Turtle $turtle)
    {
        // Route model binding автоматически найдёт черепаху по ID.
        // Удалённые через SoftDeletes записи вернут 404.
        return view('turtles.show', compact('turtle'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Turtle $turtle)
    {
        return view('turtles.edit', compact('turtle'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Turtle $turtle, TurtleImageService $images)
    {
        // Те же правила, что при создании, но собственное латинское
        // название разрешено оставлять без изменений.
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/\A[А-Яа-яЁё]+(?: [А-Яа-яЁё]+)*\z/u'],
            'scientific_name' => [
                'required', 'string', 'max:255', 'regex:/\A[A-Za-z]+(?: [A-Za-z]+)*\z/',
                Rule::unique('turtles', 'scientific_name')
                    ->ignore($turtle->getKey())
                    ->withoutTrashed(),
            ],
            'category' => ['required', Rule::in(['Морская', 'Пресноводная', 'Сухопутная'])],
            'short_description' => ['required', 'string', 'max:2000'],
            'intro_description' => ['required', 'string', 'max:5000'],
            'full_description' => ['required', 'string', 'max:10000'],
            'catalogued_at' => ['nullable', 'date_format:Y-m-d'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'name.regex' => 'Название черепахи может содержать только русские буквы и пробелы, без цифр.',
            'scientific_name.regex' => 'Латинское название может содержать только латинские буквы и пробелы, без цифр.',
            'scientific_name.unique' => 'Черепаха с таким латинским названием уже существует.',
            'image.image' => 'Выберите файл изображения.',
            'image.mimes' => 'Допустимы только JPG, PNG и WebP.',
            'image.max' => 'Размер изображения не должен превышать 5 МБ.',
        ]);

        unset($validated['image']);

        if ($request->hasFile('image')) {
            // Новая фотография уменьшается перед сохранением, затем обновляется путь.
            // Старый файл пока оставляем: исходные изображения могут
            // использоваться сидером, а запись может понадобиться восстановить.
            $validated['image_path'] = $images->store($request->file('image'));
        }

        // Без нового файла старое изображение остаётся неизменным.
        $turtle->update($validated);

        return redirect()
            ->route('turtles.show', $turtle)
            ->with('success', 'Данные черепахи успешно обновлены.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Turtle $turtle)
    {
        // Мягкое удаление: Laravel заполняет deleted_at, но не уничтожает запись.
        // Загруженное изображение оставляем на диске для возможного восстановления.
        $turtle->delete();

        return redirect()
            ->route('turtles.index')
            ->with('success', 'Черепаха удалена из каталога.');
    }
}
