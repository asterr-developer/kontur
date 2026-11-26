<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class RegistrationController
{
    public function invite(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:180']], [
            'email.required' => 'Укажите почту сотрудника.',
            'email.email' => 'Проверьте адрес электронной почты.',
        ]);

        $email = mb_strtolower($data['email']);
        $this->ensureAvailable($email);

        return redirect()->route('employees.invite')->with('invitation', URL::temporarySignedRoute(
            'register', now()->addHours(48), ['email' => $email],
        ));
    }

    public function show(Request $request)
    {
        $email = $this->invitedEmail($request);

        return response()->view('register', compact('email'))->withHeaders([
            'Cache-Control' => 'private, no-store',
            'Referrer-Policy' => 'no-referrer',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function store(Request $request)
    {
        $email = $this->invitedEmail($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ], [
            'name.required' => 'Введите имя.',
            'name.max' => 'Имя должно быть не длиннее 100 символов.',
            'password.required' => 'Введите пароль.',
            'password.min' => 'Пароль должен содержать не менее 12 символов.',
            'password.max' => 'Пароль слишком длинный.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Пароль должен занимать не более 72 байт.']);
        }

        try {
            $user = User::create([...$data, 'email' => $email, 'is_admin' => false]);
        } catch (UniqueConstraintViolationException) {
            abort(410, 'Приглашение уже использовано.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('calculator')->with('status', 'Аккаунт сотрудника создан.');
    }

    private function invitedEmail(Request $request): string
    {
        $email = $request->query('email');
        abort_unless(is_string($email) && $email !== '', 403);
        abort_if($this->exists($email), 410, 'Приглашение уже использовано.');

        return $email;
    }

    private function ensureAvailable(string $email): void
    {
        if ($this->exists($email)) {
            throw ValidationException::withMessages(['email' => 'Сотрудник с этой почтой уже зарегистрирован.']);
        }
    }

    private function exists(string $email): bool
    {
        return User::whereRaw('lower(email) = ?', [$email])->exists();
    }
}
