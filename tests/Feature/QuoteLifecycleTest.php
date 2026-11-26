<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class QuoteLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_release_share_change_request_and_second_release(): void
    {
        $this->seed();
        $employee = User::create(['name' => 'Менеджер', 'email' => 'manager@example.com', 'password' => 'local-test-password']);
        $this->actingAs($employee);

        $data = $this->configuration();
        $this->post('/quotes', [...$data, 'intent' => 'draft'])->assertRedirect('/quotes/1');
        $first = Quote::findOrFail(1);
        $this->assertTrue($first->isDraft());
        $this->assertDatabaseCount('clients', 0);
        $this->get('/quotes/1/pdf')->assertNotFound();
        $this->post('/quotes/1/share')->assertConflict();
        $this->get('/quotes/1/edit')->assertOk()->assertSee('Редактирование КП');

        $this->post('/quotes/1/edit', [...$data, 'intent' => 'draft', 'edit_version' => 0, 'project' => 'Объект'])
            ->assertRedirect('/quotes/1');
        $this->post('/quotes/1/edit', [...$data, 'intent' => 'draft', 'edit_version' => 0])->assertConflict();
        $this->post('/quotes/1/edit', [...$data, 'intent' => 'publish', 'edit_version' => 1, 'project' => 'Объект', 'client' => 'Клиент'])
            ->assertRedirect('/quotes/1');
        $this->post('/quotes/1/edit', [...$data, 'intent' => 'draft', 'edit_version' => 2])->assertConflict();
        $this->get('/quotes/1/edit')->assertConflict();

        $this->from('/quotes/1')->post('/quotes/1/share')->assertRedirect('/quotes/1');
        $first->refresh();
        $public = '/p/'.$first->share_token;
        $firstTotal = $first->total;
        $this->assertNotNull($first->published_at);
        $this->post('/quotes/1/share')->assertRedirect();
        $this->assertSame($public, '/p/'.$first->fresh()->share_token);

        Auth::logout();
        $this->get($public)->assertOk()->assertSee('Коммерческое предложение')->assertDontSee('История КП')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get($public.'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->postJson($public.'/response', ['decision' => 'changes'])->assertUnprocessable()->assertJsonValidationErrors('comment');
        $this->post($public.'/response', ['decision' => 'changes', 'comment' => 'Замените стеклопакет.'])->assertRedirect($public);
        $this->post($public.'/response', ['decision' => 'accepted'])->assertRedirect($public);
        $this->assertSame('changes', $first->fresh()->decision);

        $this->actingAs($employee);
        $this->get('/quotes/1')->assertOk()->assertSee('Замените стеклопакет.');
        $this->post('/quotes/1/versions')->assertRedirect('/quotes/2/edit');
        $this->post('/quotes/1/versions')->assertRedirect('/quotes/2/edit');
        $this->assertDatabaseCount('quotes', 2);
        $this->get($public)->assertOk();

        $data['items'][0]['glass'] = 'glass_energy';
        $this->post('/quotes/2/edit', [...$data, 'intent' => 'publish', 'edit_version' => 0, 'client_id' => $first->client_id, 'project' => 'Объект'])
            ->assertRedirect('/quotes/2');
        $second = Quote::findOrFail(2);
        $this->assertSame(2, $second->version);
        $this->assertSame(1, $second->series_id);
        $this->assertGreaterThan($firstTotal, $second->total);
        $this->assertSame($firstTotal, $first->fresh()->total);
        $this->get($public)->assertNotFound();

        $this->post('/quotes/2/share')->assertRedirect();
        $shared = '/p/'.$second->fresh()->share_token;
        Auth::logout();
        $this->post($shared.'/response', ['decision' => 'accepted'])->assertRedirect($shared);
        $this->assertSame('accepted', $second->fresh()->decision);

        $this->actingAs($employee);
        $this->delete('/quotes/2/share')->assertRedirect();
        $this->get($shared)->assertNotFound();
        $this->assertSame('accepted', $second->fresh()->decision);
    }

    public function test_expired_link_cannot_show_download_or_accept(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name' => 'Менеджер', 'email' => 'manager@example.com', 'password' => 'local-test-password']));
        $this->post('/quotes', [...$this->configuration(), 'client' => 'Тест', 'project' => 'Объект'])
            ->assertRedirect('/quotes/1');
        $this->post('/quotes/1/share')->assertRedirect();
        $public = '/p/'.Quote::findOrFail(1)->share_token;
        $this->travel(15)->days();

        $this->get($public)->assertNotFound();
        $this->get($public.'/pdf')->assertNotFound();
        $this->post($public.'/response', ['decision' => 'accepted'])->assertNotFound();
        $this->assertNull(Quote::findOrFail(1)->decision);
    }

    private function configuration(): array
    {
        return [
            'items' => [[
                'type' => 'type_window', 'width' => 1200, 'height' => 1400, 'quantity' => 2,
                'profile' => 'profile_pvc', 'glass' => 'glass_double', 'hardware' => 'hardware', 'work' => ['installation'],
            ]],
            'services' => ['delivery'],
            'discount_type' => 'percent',
            'discount_value' => 5,
            'revision' => $this->get('/')->viewData('revision'),
        ];
    }
}
