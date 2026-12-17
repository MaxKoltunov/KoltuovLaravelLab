<?php

namespace App\Http\Resources;

use App\Support\ApiFriendStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TurtleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'scientific_name' => $this->scientific_name,
            'category' => $this->category,
            'short_description' => $this->short_description,
            'intro_description' => $this->intro_description,
            'full_description' => $this->full_description,
            'image_path' => $this->image_path,
            'image_url' => $this->image_path ? asset('storage/'.$this->image_path) : null,
            'catalogued_at' => $this->catalogued_at?->toDateString(),
            'user_id' => $this->user_id,
            'is_friend' => ApiFriendStatus::forOwner($request, $this->user_id),
            'user' => $this->whenLoaded('user', fn () => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'username' => $this->user->username,
            ]),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'deleted_at' => $this->deleted_at?->toISOString(),
        ];
    }
}
