<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_workspace_and_manager_can_sign_in(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/quotes/1/pdf')->assertRedirect('/login');
        $this->put('/rates')->assertRedirect('/login');
        $this->get('/login')->assertOk();

        $manager = $this->manager();
        $this->post('/login', ['email' => $manager->email, 'password' => 'incorrect-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $manager->email, 'password' => 'local-test-password'])
            ->assertRedirect('/quotes/1/pdf');
        $this->assertAuthenticatedAs($manager);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_pdf_and_history_keep_original_prices_after_rate_changes(): void
    {
        $this->seed();
        $this->actingAs($this->manager());
        $this->get('/')->assertOk()->assertSee('Расчёт остекления');

        $data = $this->quoteData();
        $this->post('/quotes', $data)->assertRedirect('/quotes/1');
        $quote = Quote::findOrFail(1);
        $this->assertSame(60720, $quote->total);

        $prices = DB::table('rates')->pluck('price', 'code')->all();
        $prices['profile_pvc'] = 7900;
        $this->get('/rates')->assertOk();
        $this->put('/rates', ['revision' => $data['revision'], 'prices' => $prices])
            ->assertRedirect('/rates');

        $this->post('/quotes', $data)->assertSessionHasErrors('revision');
        $this->put('/rates', ['revision' => $data['revision'], 'prices' => $prices])
            ->assertSessionHasErrors('revision');
        $this->assertDatabaseCount('quotes', 1);

        $this->post('/quotes', $this->quoteData())->assertRedirect('/quotes/2');
        $this->assertSame(64920, Quote::findOrFail(2)->total);
        $this->assertSame(6900, $quote->fresh()->lines[0]['price']);
        $this->get('/quotes')->assertOk()->assertSee('КП-0001')->assertSee('64 920');
        $this->get('/quotes/1')->assertOk()->assertSee('60 720')->assertSee('6 900');
        $response = $this->get('/quotes/1/pdf')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="quote-1.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $cached = Cache::get('quote-pdf:v1:1');
        $this->assertSame($response->getContent(), $cached['data']);
        $repeat = $this->get('/quotes/1/pdf')->assertOk();
        $this->assertSame($response->getContent(), $repeat->getContent());

        DB::table('quotes')->where('id', 1)->update(['project' => 'Уточнённое название объекта']);
        $this->get('/quotes/1/pdf')->assertOk();
        $this->assertNotSame($cached['fingerprint'], Cache::get('quote-pdf:v1:1')['fingerprint']);
    }

    public function test_invalid_dimensions_duplicates_and_incomplete_rates_do_not_write(): void
    {
        $this->seed();
        $this->actingAs($this->manager());

        $this->post('/quotes', [...$this->quoteData(), 'width' => 299, 'extras' => ['installation', 'installation']])
            ->assertSessionHasErrors(['width', 'extras.0']);
        $this->put('/rates', ['revision' => $this->revision(), 'prices' => ['profile_pvc' => 1]])
            ->assertSessionHasErrors('prices');
        $this->assertDatabaseCount('quotes', 0);
        $this->assertDatabaseHas('rates', ['code' => 'profile_pvc', 'price' => 6900]);
    }

    private function manager(): User
    {
        return User::create(['name' => 'Менеджер', 'email' => 'test@example.com', 'password' => 'local-test-password', 'is_admin' => true]);
    }

    private function quoteData(): array
    {
        return [
            'client' => 'ООО «Линия»',
            'project' => 'Офис на Лесной',
            'width' => 1500,
            'height' => 1400,
            'quantity' => 2,
            'profile' => 'profile_pvc',
            'glass' => 'glass_double',
            'extras' => ['installation', 'delivery'],
            'revision' => $this->revision(),
        ];
    }

    private function revision(): string
    {
        return $this->get('/')->viewData('revision');
    }
}
