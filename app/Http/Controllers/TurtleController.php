<?php

namespace App\Http\Controllers;

use App\Http\Requests\TurtleRequest;
use App\Models\Turtle;
use App\Services\TurtleImageService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TurtleController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function index()
    {
        // Получаем все неудалённые записи из SQLite
        $turtles = Turtle::with('user')->orderBy('id')->get();

        // Передаём данные в Blade-представление
        return view('turtles.index', compact('turtles'));
    }


    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        Gate::authorize('turtles.create');

        return view('turtles.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(TurtleRequest $request, TurtleImageService $images)
    {
        Gate::authorize('turtles.create');

        // Правила валидации находятся в TurtleRequest.
        $validated = $request->validated();

        // Перед сохранением файл уменьшается на сервере. В БД остаётся только путь.
        unset($validated['image']);
        if ($request->hasFile('image')) {
            $validated['image_path'] = $images->store($request->file('image'));
        }

        // Владелец берётся из сессии, а не из данных формы.
        $turtle = $request->user()->turtles()->create($validated);

        return redirect()
            ->route('turtles.show', $turtle)
            ->with('success', 'Черепаха успешно добавлена в каталог.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Turtle $turtle)
    {
        // Удалённые записи доступны только администратору.
        if ($turtle->trashed()) {
            abort_unless(Gate::allows('turtles.view-deleted'), 404);
        }

        // Загружаем авторов комментариев заранее, чтобы избежать N+1 запросов.
        $turtle->load([
            'user',
            'comments' => fn ($query) => $query->with('user')->orderBy('created_at')->orderBy('id'),
        ]);

        // Обратная связь уже известна: проверка прав каждого комментария не требует новых запросов.
        foreach ($turtle->comments as $comment) {
            $comment->setRelation('turtle', $turtle);
        }

        // Один запрос к списку друзей независимо от количества комментариев.
        $friendIds = $request->user()
            ? $request->user()->friends()->pluck('users.id')->map(fn ($id) => (int) $id)->all()
            : [];

        return view('turtles.show', [
            'turtle' => $turtle,
            'friendIds' => $friendIds,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Turtle $turtle)
    {
        Gate::authorize('turtles.update', $turtle);

        return view('turtles.edit', compact('turtle'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(TurtleRequest $request, Turtle $turtle, TurtleImageService $images)
    {
        Gate::authorize('turtles.update', $turtle);

        $validated = $request->validated();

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
     * Проверка уникальности латинского названия при выходе из поля формы.
     * Окончательная проверка всё равно выполняется в TurtleRequest при сохранении.
     */
    public function checkScientificName(Request $request, ?Turtle $turtle = null)
    {
        if ($turtle) {
            Gate::authorize('turtles.update', $turtle);
        } else {
            Gate::authorize('turtles.create');
        }

        $validated = $request->validate([
            'scientific_name' => [
                'required', 'string', 'max:255',
                'regex:/\\A[A-Za-z]+(?: [A-Za-z]+)*\\z/',
            ],
        ]);

        $query = Turtle::where('scientific_name', $validated['scientific_name']);

        // Собственное название разрешено при редактировании.
        if ($turtle) {
            $query->where('id', '!=', $turtle->getKey());
        }

        // SoftDeletes автоматически исключает удалённые записи.
        return response()->json(['available' => ! $query->exists()]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Turtle $turtle)
    {
        Gate::authorize('turtles.delete', $turtle);

        // Мягкое удаление: Laravel заполняет deleted_at, но не уничтожает запись.
        // Загруженное изображение оставляем на диске для возможного восстановления.
        $turtle->delete();

        return redirect()
            ->route('turtles.index')
            ->with('success', 'Черепаха удалена из каталога.');
    }

    // Общая корзина администратора.
    public function trash()
    {
        Gate::authorize('turtles.view-deleted');

        $turtles = Turtle::onlyTrashed()->with('user')->orderBy('id')->get();

        return view('turtles.index', [
            'turtles' => $turtles,
            'trashOnly' => true,
        ]);
    }

    /**
     * Массовое управление корзиной. Только администратор может работать
     * с мягко удалёнными записями всех пользователей.
     */
    public function bulkTrash(Request $request)
    {
        Gate::authorize('turtles.view-deleted');

        $selectedActions = ['restore_selected', 'delete_selected'];
        $allowedActions = [...$selectedActions, 'restore_all', 'delete_all'];

        $validated = $request->validate([
            'action' => ['required', Rule::in($allowedActions)],
            'ids' => [
                Rule::requiredIf(fn () => in_array($request->input('action'), $selectedActions, true)),
                'array',
                'min:1',
            ],
            'ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], [
            'ids.required' => 'Выберите хотя бы одну черепаху.',
            'ids.min' => 'Выберите хотя бы одну черепаху.',
            'ids.array' => 'Некорректный список выбранных черепах.',
        ]);

        $action = $validated['action'];
        $selected = in_array($action, $selectedActions, true);
        $restore = str_starts_with($action, 'restore');

        $query = Turtle::onlyTrashed();
        if ($selected) {
            $ids = array_map('intval', $validated['ids']);
            $query->whereIn('id', $ids);
        }

        // Получаем модели, а не используем массовый UPDATE / DELETE:
        // это сохраняет проверки прав, уникальности и события Eloquent.
        $turtles = $query->orderBy('id')->get();

        if ($selected && $turtles->count() !== count($ids)) {
            return redirect()->route('turtles.trash')->withErrors([
                'ids' => 'Некоторые выбранные черепахи уже отсутствуют в корзине. Обновите страницу.',
            ]);
        }

        $processed = 0;
        $skipped = 0;

        foreach ($turtles as $turtle) {
            // Отдельно проверяем право на каждую запись.
            Gate::authorize($restore ? 'turtles.restore' : 'turtles.force-delete', $turtle);

            if ($restore) {
                try {
                    $turtle->restore();
                    $processed++;
                } catch (ValidationException $exception) {
                    // Например, название уже занято другой активной черепахой.
                    $skipped++;
                }
            } else {
                $turtle->forceDelete();
                $processed++;
            }
        }

        $message = $restore
            ? "Восстановлено черепах: {$processed}."
            : "Окончательно удалено черепах: {$processed}.";

        $redirect = redirect()->route('turtles.trash')->with('success', $message);

        if ($skipped) {
            $redirect->with('warning', "Не удалось восстановить черепах: {$skipped}. Проверьте совпадающие латинские названия.");
        }

        return $redirect;
    }

    public function restore(Turtle $turtle)
    {
        Gate::authorize('turtles.restore', $turtle);

        $turtle->restore();

        return redirect()->route('turtles.show', $turtle)
            ->with('success', 'Черепаха восстановлена.');
    }

    public function forceDelete(Turtle $turtle)
    {
        Gate::authorize('turtles.force-delete', $turtle);

        // Удаляем строку без возможности восстановления. Общие файлы
        // изображений оставляем: они могут использоваться другими записями.
        $turtle->forceDelete();

        return redirect()->route('turtles.trash')
            ->with('success', 'Черепаха удалена окончательно.');
    }
}
