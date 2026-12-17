<?php

namespace App\Http\Resources;

use App\Support\ApiFriendStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isSelf = $request->user()?->is($this->resource) ?? false;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'is_friend' => ApiFriendStatus::forOwner($request, $this->id),
            // Личные данные доступны только самому владельцу аккаунта.
            'email' => $this->when($isSelf, $this->email),
            'is_admin' => $this->when($isSelf, $this->is_admin),
            'turtles_count' => $this->whenCounted('turtles'),
            'turtles' => TurtleResource::collection($this->whenLoaded('turtles')),
        ];
    }
}
