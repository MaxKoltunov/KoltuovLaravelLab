@extends('layouts.app')

@section('title', 'Мой профиль — Портал для зоологов')

@section('content')
    <section class="family-info">
        <h1 class="family-title">Мой профиль</h1>
        <div class="card family-content mb-3">
            <div class="card-body p-4">
                <h2 class="h5">Личные данные</h2>
                <p class="mb-1">Имя: {{ $user->name }}</p>
                <p class="mb-1">Логин: {{ $user->username }}</p>
                <p class="mb-1">Электронная почта: {{ $user->email }}</p>
                <p class="mb-0">Роль: {{ $user->isAdmin() ? 'Администратор' : 'Пользователь' }}</p>
            </div>
        </div>

        <div class="card family-content">
            <div class="card-body p-4">
                <h2 class="h5">OAuth2-токены</h2>
                <p class="text-muted">Персональный токен позволяет выполнять REST API-запросы от вашего имени.</p>

                @if ($plainToken !== null)
                    <div class="alert alert-success">
                        <label for="accessToken" class="form-label fw-bold">Ваш новый токен</label>
                        <textarea id="accessToken" class="form-control font-monospace mb-2" rows="4" readonly
                                  spellcheck="false" autocomplete="off">{{ $plainToken }}</textarea>
                        <p class="mb-1">Скопируйте токен сейчас. После перехода на другую страницу его значение больше не будет показано.</p>
                        <p class="mb-0">В Postman выберите Authorization → Bearer Token и вставьте токен. Не передавайте его другим людям.</p>
                        <a href="{{ route('profile.show') }}" class="btn btn-sm btn-outline-success mt-2">Готово</a>
                    </div>
                @endif

                <form method="POST" action="{{ route('profile.tokens.store') }}" class="mb-4">
                    @csrf
                    <label for="tokenName" class="form-label">Название токена</label>
                    <div class="d-flex flex-wrap gap-2">
                        <input id="tokenName" name="name" type="text" maxlength="100" required
                               class="form-control w-auto @error('name') is-invalid @enderror"
                               value="{{ old('name', 'Postman') }}">
                        <button type="submit" class="btn btn-primary">Сгенерировать токен</button>
                    </div>
                    @error('name')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </form>

                <h3 class="h6">Мои токены</h3>
                <div class="list-group">
                    @forelse ($tokens as $token)
                        <div class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div>
                                <span class="fw-semibold">{{ $token->name }}</span>
                                @if ($token->expires_at?->isPast())
                                    <span class="badge text-bg-secondary">Истёк</span>
                                @else
                                    <span class="badge text-bg-success">Активен</span>
                                @endif
                                <div class="text-muted small">Создан: {{ $token->created_at?->format('d.m.Y H:i') }}</div>
                                <div class="text-muted small">Действует до: {{ $token->expires_at?->format('d.m.Y H:i') ?? '—' }}</div>
                            </div>
                            <form method="POST" action="{{ route('profile.tokens.destroy', $token->id) }}" class="m-0">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">Отозвать</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted mb-0">У вас пока нет токенов.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@endsection
