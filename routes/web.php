<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\QuoteShareController;
use App\Http\Controllers\RateImportController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'login')->name('login');
    Route::get('/register', [RegistrationController::class, 'show'])->middleware('signed')->name('register');
    Route::post('/register', [RegistrationController::class, 'store'])->middleware(['signed', 'throttle:8,1']);
    Route::post('/login', function (Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        if (strlen($credentials['password']) > 72 || !Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Проверьте почту и пароль.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('calculator'));
    })->middleware('throttle:8,1');
});

Route::prefix('p/{token}')->where(['token' => '[A-Za-z0-9]{48}'])->controller(QuoteShareController::class)->group(function (): void {
    Route::get('/', 'show')->middleware('throttle:90,1')->name('shared.show');
    Route::get('/pdf', 'pdf')->middleware('throttle:20,1')->name('shared.pdf');
    Route::post('/response', 'respond')->middleware('throttle:8,1')->name('shared.respond');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::middleware('can:invite-employees')->group(function (): void {
        Route::view('/employees/invite', 'employee-invite')->name('employees.invite');
        Route::post('/employees/invite', [RegistrationController::class, 'invite'])->middleware('throttle:15,1')->name('employees.invite.store');
    });

    Route::resource('clients', ClientController::class)->only(['index', 'store', 'show', 'update']);

    Route::post('/quotes/{quote}/share', [QuoteShareController::class, 'issue'])->whereNumber('quote')->name('quotes.share');
    Route::delete('/quotes/{quote}/share', [QuoteShareController::class, 'revoke'])->whereNumber('quote')->name('quotes.revoke');
    Route::middleware('can:manage-rates')->prefix('rates/import')->controller(RateImportController::class)->group(function (): void {
        Route::get('/template', 'template')->name('rates.template');
        Route::post('/preview', 'preview')->name('rates.import.preview');
        Route::post('/apply', 'apply')->name('rates.import.apply');
    });

    Route::controller(WorkspaceController::class)->group(function (): void {
        Route::get('/', 'calculator')->name('calculator');
        Route::post('/quote-preview', 'preview')->name('quotes.preview');
        Route::get('/quotes', 'history')->name('quotes.index');
        Route::post('/quotes', 'store')->name('quotes.store');
        Route::get('/quotes/{quote}/edit', 'calculator')->whereNumber('quote')->name('quotes.edit');
        Route::post('/quotes/{quote}/edit', 'store')->whereNumber('quote')->name('quotes.update');
        Route::post('/quotes/{quote}/versions', 'newVersion')->whereNumber('quote')->name('quotes.version');
        Route::get('/quotes/{quote}', 'show')->whereNumber('quote')->name('quotes.show');
        Route::get('/quotes/{quote}/pdf', 'pdf')->whereNumber('quote')->name('quotes.pdf');
        Route::get('/rates', 'rates')->middleware('can:manage-rates')->name('rates.index');
        Route::put('/rates', 'updateRates')->middleware('can:manage-rates')->name('rates.update');
    });
});
