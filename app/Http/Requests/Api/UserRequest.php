<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('user');
        $actor = $this->user('api');

        // Создавать обычные аккаунты можно с токеном; менять — свой или любой от имени администратора.
        return $actor !== null && (! ($target instanceof User) || $actor->is($target) || $actor->isAdmin());
    }

    public function rules(): array
    {
        $target = $this->route('user');
        $updating = $target instanceof User;
        $username = Rule::unique('users', 'username');
        $email = Rule::unique('users', 'email');

        if ($updating) {
            $username->ignore($target->getKey());
            $email->ignore($target->getKey());
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/^[a-z][a-z0-9_]*\z/', $username],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'regex:/@[^@\s]+\.[^@.\s]+\z/u', 'max:255', $email],
            'password' => $updating
                ? ['sometimes', 'required', 'confirmed', Password::defaults()]
                : ['required', 'confirmed', Password::defaults()],
        ];

        if ($updating && $this->user('api')->is($target)) {
            // При изменении собственной почты или пароля требуется текущий пароль.
            $rules['current_password'] = [
                Rule::requiredIf(fn () => $this->has('password') || $this->input('email') !== $target->email),
                'nullable', 'string', 'current_password:api',
            ];
        } elseif ($updating) {
            // Администратор может изменить чужие имя, логин и почту, но не пароль.
            $rules['password'] = ['missing'];
            $rules['password_confirmation'] = ['missing'];
            $rules['current_password'] = ['missing'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Имя пользователя должно начинаться с латинской буквы и содержать только строчные латинские буквы, цифры и подчёркивания.',
            'username.unique' => 'Это имя пользователя уже занято.',
            'email.email' => 'Введите корректный адрес электронной почты.',
            'email.regex' => 'Введите полный адрес электронной почты, например name@gmail.com.',
            'password.missing' => 'Изменить пароль может только владелец аккаунта.',
            'password_confirmation.missing' => 'Нельзя передавать подтверждение чужого пароля.',
            'current_password.missing' => 'При изменении чужого профиля текущий пароль не передаётся.',
            'current_password.required' => 'Для изменения почты или пароля укажите текущий пароль.',
            'current_password.current_password' => 'Текущий пароль указан неверно.',
        ];
    }
}
