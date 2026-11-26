<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('manager:create {email} {--admin : Allow editing the price list}', function (string $email): int {
    $password = $this->secret('Пароль (минимум 12 символов)');

    $validator = Validator::make(compact('email', 'password'), [
        'email' => ['required', 'email', 'max:180', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);

    if ($validator->fails() || strlen((string) $password) > 72) {
        $this->error('Укажите свободный email и пароль от 12 символов до 72 байт.');

        return 1;
    }

    User::create(['name' => 'Менеджер', 'email' => $email, 'password' => $password, 'is_admin' => $this->option('admin')]);
    $this->info('Учётная запись создана.');

    return 0;
})->purpose('Create a workspace manager');
