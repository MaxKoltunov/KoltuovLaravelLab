<?php

namespace App\Http\Resources;

use App\Support\ApiFriendStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'turtle_id' => $this->turtle_id,
            'user_id' => $this->user_id,
            'text' => $this->text,
            'is_friend' => ApiFriendStatus::forOwner($request, $this->user_id),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
