<?php

namespace App\Support;

use Illuminate\Http\Request;

class ApiFriendStatus
{
    private const ATTRIBUTE = 'api.friend_ids';

    public static function forOwner(Request $request, ?int $ownerId): bool
    {
        $actor = $request->user('api');

        // Собственная запись и запись без владельца не являются записями друга.
        if ($actor === null || $ownerId === null || (int) $actor->id === $ownerId) {
            return false;
        }

        // Получаем список друзей один раз за HTTP-запрос, включая вложенные ресурсы.
        // Следующий запрос заново прочитает актуальные связи из базы данных.
        if (! $request->attributes->has(self::ATTRIBUTE)) {
            $request->attributes->set(
                self::ATTRIBUTE,
                array_fill_keys($actor->friends()->pluck('users.id')->all(), true),
            );
        }

        return isset($request->attributes->get(self::ATTRIBUTE)[$ownerId]);
    }
}
