<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_invites_an_employee_who_registers_once(): void
    {
        $admin = User::create(['name' => 'Администратор', 'email' => 'admin@example.com', 'password' => 'local-test-password', 'is_admin' => true]);
        $this->actingAs($admin);
        $this->get('/employees/invite')->assertOk();
        $this->post('/employees/invite', ['email' => 'Employee@example.com'])->assertRedirect('/employees/invite');
        $url = session('invitation');
        $this->get('/employees/invite')->assertOk()->assertSee('Ссылка готова');

        Auth::logout();
        $this->get($url)->assertOk()->assertSee('employee@example.com');
        $this->post($url, ['name' => 'Сотрудник', 'password' => 'my-local-password', 'password_confirmation' => 'different'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseCount('users', 1);

        $this->post($url, [
            'name' => 'Сотрудник', 'email' => 'different@example.com', 'is_admin' => true,
            'password' => 'my-local-password', 'password_confirmation' => 'my-local-password',
        ])->assertRedirect('/');
        $employee = User::where('email', 'employee@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($employee);
        $this->assertFalse($employee->is_admin);
        $this->assertTrue(Hash::check('my-local-password', $employee->password));
        $this->get('/employees/invite')->assertForbidden();
        $this->post('/employees/invite', ['email' => 'next@example.com'])->assertForbidden();
        $this->get('/rates')->assertForbidden();

        Auth::logout();
        $this->get($url)->assertGone();
        $this->post('/login', ['email' => 'employee@example.com', 'password' => 'my-local-password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($employee);
    }

    public function test_unsigned_tampered_and_expired_links_are_rejected(): void
    {
        $admin = User::create(['name' => 'Администратор', 'email' => 'admin@example.com', 'password' => 'local-test-password', 'is_admin' => true]);
        $this->actingAs($admin);
        $this->post('/employees/invite', ['email' => 'employee@example.com']);
        $url = session('invitation');
        Auth::logout();
        $this->get('/register')->assertForbidden();
        $this->get(str_replace('employee', 'another', $url))->assertForbidden();
        $this->travel(49)->hours();
        $this->get($url)->assertForbidden();
        $this->post($url)->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }
}
