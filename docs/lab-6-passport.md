# ЛР №6 — настройка Laravel Passport

После получения ветки установите зависимость и обновите lock-файл (один раз, если он ещё не обновлён):

```bash
composer update laravel/passport --with-dependencies
php artisan optimize:clear
php artisan migrate
php artisan passport:keys
php artisan passport:client --personal
```

При создании personal access client укажите имя (например, Turtle API) и провайдер users, если будет предложен выбор. Не пересоздавайте ключи и клиента без необходимости. Не публикуйте приватный ключ, секрет клиента или токены. Миграции взяты из Laravel Passport v13.14.0; повторно публиковать их не нужно.

После обновления зависимости добавьте composer.lock в Git. На других машинах с актуальным lock-файлом используйте composer install.

Проверка:

```bash
php artisan route:list --path=api
php artisan test --filter=ApiAuthenticationTest
```

GET /api/user с заголовком Accept: application/json без токена должен возвращать 401. После выпуска токена используйте Authorization: Bearer <token>. Веб-авторизация по-прежнему использует guard web.

Интерфейс выпуска персонального токена будет добавлен на следующем этапе.
