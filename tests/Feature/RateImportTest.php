<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RateCatalog;
use App\Services\RateWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RateImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_previews_excel_prices_then_confirms_changes(): void
    {
        $this->seed();
        $this->actingAs($this->user(true));
        $this->get('/rates/import/template')->assertOk()->assertDownload('kontur-rates.xlsx');

        $this->upload(['profile_pvc' => 8100, 'rush' => 13])->assertRedirect('/rates');
        $preview = session('rates_import');
        $this->assertSame(8100, $preview['changes']['profile_pvc']['new']);
        $this->assertDatabaseHas('rates', ['code' => 'profile_pvc', 'price' => 6900]);
        $this->get('/rates')->assertOk()->assertSee('Изменения перед применением')->assertSee('8 100');

        $this->post('/rates/import/apply', ['token' => $preview['token']])->assertRedirect('/rates');
        $this->assertDatabaseHas('rates', ['code' => 'profile_pvc', 'price' => 8100]);
        $this->assertDatabaseHas('rates', ['code' => 'rush', 'price' => 13]);
        $this->post('/rates/import/apply', ['token' => $preview['token']])->assertSessionHasErrors('workbook');
    }

    public function test_invalid_stale_and_unauthorized_imports_do_not_apply_prices(): void
    {
        $this->seed();
        $this->actingAs($this->user(false));
        $this->get('/rates/import/template')->assertForbidden();
        $this->post('/rates/import/preview')->assertForbidden();
        $this->post('/rates/import/apply')->assertForbidden();

        $this->actingAs($this->user(true));
        $this->upload(['profile_pvc' => 8100, 'rush' => 101])->assertSessionHasErrors('workbook');
        $this->assertNull(session('rates_import'));
        $this->assertDatabaseHas('rates', ['code' => 'profile_pvc', 'price' => 6900]);

        $this->upload(['profile_pvc' => 8100])->assertRedirect('/rates');
        $token = session('rates_import.token');
        DB::table('rates')->where('code', 'glass_double')->update(['price' => 4000]);
        $this->post('/rates/import/apply', compact('token'))->assertSessionHasErrors('revision');
        $this->assertDatabaseHas('rates', ['code' => 'profile_pvc', 'price' => 6900]);

        $this->post('/rates/import/preview', ['workbook' => UploadedFile::fake()->createWithContent('invalid.xlsx', 'broken')])
            ->assertSessionHasErrors('workbook');
    }

    private function upload(array $changes)
    {
        $rates = RateCatalog::all();
        foreach ($changes as $code => $price) {
            $rates[$code]->price = $price;
        }

        $file = tempnam(sys_get_temp_dir(), 'rates-test-');
        try {
            (new RateWorkbook)->write($file, $rates);

            return $this->post('/rates/import/preview', ['workbook' => new UploadedFile($file, 'rates.xlsx', test: true)]);
        } finally {
            unlink($file);
        }
    }

    private function user(bool $admin): User
    {
        return User::create([
            'name' => 'Менеджер', 'email' => ($admin ? 'admin' : 'staff').'@example.com',
            'password' => 'local-test-password', 'is_admin' => $admin,
        ]);
    }
}
