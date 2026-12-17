<header class="header">
    <nav class="navbar navbar-expand-lg">
        <div class="container header__content">
            <a class="navbar-brand header__brand" href="{{ route('turtles.index') }}">
                <div class="logo">
                    <img src="{{ asset('storage/images/logo.jpg') }}"
                         alt="Логотип" class="logo__img img-fluid">
                </div>
                <span class="site-name">Портал для зоологов</span>
            </a>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @if ($showCatalogActions ?? false)
                @can('turtles.create')
                    <a href="{{ route('turtles.create') }}"
                       class="btn-login text-decoration-none">Добавить</a>
                    <button class="btn-login" type="button" id="uploadButton">
                        Загрузить
                    </button>
                @endcan
                @endif

                @guest
                    <a href="{{ route('login') }}" class="btn btn-outline-primary">Войти</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Регистрация</a>
                @else
                    <a href="{{ route('users.index') }}" class="btn btn-outline-primary">Пользователи</a>
                    <a href="{{ route('friends.index') }}" class="btn btn-outline-primary">Друзья</a>
                    <a href="{{ route('feed.index') }}" class="btn {{ request()->routeIs('feed.index') ? 'btn-primary' : 'btn-outline-primary' }}">Лента друзей</a>
                    <a href="{{ route('users.turtles', auth()->user()) }}" class="btn btn-outline-primary">Мои черепахи</a>
                    @can('turtles.view-deleted')
                        <a href="{{ route('turtles.trash') }}" class="btn btn-outline-danger">Корзина</a>
                    @endcan
                    <a href="{{ route('profile.show') }}" class="btn {{ request()->routeIs('profile.*') ? 'btn-primary' : 'btn-outline-primary' }}">Профиль</a>
                    <span class="text-muted">{{ auth()->user()->name }}
                        @can('turtles.view-deleted') <span class="badge text-bg-warning">Администратор</span> @endcan
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-secondary">Выйти</button>
                    </form>
                @endguest
            </div>
        </div>
    </nav>
</header>
