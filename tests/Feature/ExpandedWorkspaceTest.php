<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpandedWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_quote_multiple_constructions_for_a_saved_client(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name' => 'Оператор', 'email' => 'staff@example.com', 'password' => 'local-test-password']));
        $this->get('/rates')->assertForbidden();
        $this->put('/rates', [])->assertForbidden();

        $this->post('/clients', ['name' => 'Бюро Свет', 'phone' => '+7 900 000-00-00', 'email' => 'office@example.com'])
            ->assertRedirect('/clients/1');
        $client = Client::firstOrFail();
        $this->get('/clients?q=office')->assertOk()->assertSee('Бюро Свет');
        $this->get('/?client=1')->assertOk()->assertSee('value="1" selected', false)->assertDontSee('href="'.url('/rates').'"', false);

        $data = $this->requestData();
        $this->postJson('/quote-preview', $data)->assertOk()
            ->assertJsonPath('constructions.0.area', 4)
            ->assertJsonPath('lines.4.quantity', 12)
            ->assertJsonPath('lines.5.price_unit', '%')
            ->assertJsonPath('discount.amount', 4632)
            ->assertJsonPath('total', 88008);
        $this->assertDatabaseCount('quotes', 0);

        $this->post('/quotes', [...$data, 'client_id' => $client->id, 'project' => 'Входная группа'])
            ->assertRedirect('/quotes/1');
        $this->get('/quotes/1')->assertOk()->assertSee('Стеклянная перегородка')->assertSee('88 008');
        $this->get('/quotes/1/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->put('/clients/1', ['name' => 'Бюро Новый Свет'])->assertRedirect('/clients/1');
        $this->get('/clients/1')->assertOk()->assertSee('Бюро Новый Свет')->assertSee('КП-0001');
        $this->assertSame('Бюро Свет', Quote::findOrFail(1)->client);
    }

    public function test_invalid_percentages_and_duplicate_work_are_rejected(): void
    {
        $this->seed();
        $this->actingAs(User::create([
            'name' => 'Администратор',
            'email' => 'admin@example.com',
            'password' => 'local-test-password',
            'is_admin' => true,
        ]));
        $data = $this->requestData();
        $data['items'][0]['work'] = ['seal', 'seal'];
        $this->postJson('/quote-preview', [...$data, 'discount_value' => 101])
            ->assertUnprocessable()->assertJsonValidationErrors(['discount_value', 'items.0.work']);
        $this->assertDatabaseCount('quotes', 0);

        $rates = $this->get('/rates')->assertOk()->viewData('rates');
        $prices = array_map(fn ($rate) => $rate->price, $rates);
        $this->put('/rates', ['revision' => $data['revision'], 'prices' => [...$prices, 'rush' => 101]])
            ->assertSessionHasErrors('prices.rush');
        $this->assertDatabaseHas('rates', ['code' => 'rush', 'price' => 10]);
    }

    public function test_fixed_discount_is_capped_at_the_order_subtotal(): void
    {
        $this->seed();
        $this->actingAs(User::create(['name' => 'Оператор', 'email' => 'staff@example.com', 'password' => 'local-test-password']));

        $this->postJson('/quote-preview', [
            ...$this->requestData(),
            'discount_type' => 'fixed',
            'discount_value' => 200000,
        ])->assertOk()->assertJsonPath('discount.amount', 92640)->assertJsonPath('total', 0);
    }

    private function requestData(): array
    {
        return [
            'items' => [
                ['type' => 'type_window', 'width' => 1000, 'height' => 2000, 'quantity' => 2,
                    'profile' => 'profile_pvc', 'glass' => 'glass_double', 'hardware' => 'hardware_reinforced', 'work' => ['seal', 'rush']],
                ['type' => 'type_partition', 'width' => 1000, 'height' => 1000, 'quantity' => 1,
                    'profile' => 'profile_aluminium', 'glass' => 'glass_energy', 'hardware' => 'hardware', 'work' => ['installation']],
            ],
            'services' => ['delivery'],
            'discount_type' => 'percent',
            'discount_value' => 5,
            'revision' => $this->get('/')->viewData('revision'),
        ];
    }
}
