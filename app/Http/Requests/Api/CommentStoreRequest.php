<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\CommentRequest;
use Illuminate\Validation\Rule;

class CommentStoreRequest extends CommentRequest
{
    public function authorize(): bool
    {
        return $this->user('api') !== null;
    }

    public function rules(): array
    {
        return parent::rules() + [
            'turtle_id' => ['required', 'integer', Rule::exists('turtles', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'turtle_id.required' => 'Укажите черепаху.',
            'turtle_id.integer' => 'Идентификатор черепахи должен быть целым числом.',
            'turtle_id.exists' => 'Активная черепаха с таким идентификатором не найдена.',
        ];
    }
}
