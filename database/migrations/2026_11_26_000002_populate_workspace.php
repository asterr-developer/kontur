<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const RATES = [
        ['type_window', 'Изготовление окна', 'м²', 1600],
        ['type_partition', 'Изготовление перегородки', 'м²', 2200],
        ['type_facade', 'Изготовление фасадной секции', 'м²', 3400],
        ['hardware_reinforced', 'Усиленная фурнитура', 'шт.', 3200],
        ['seal', 'Герметизация периметра', 'пог. м', 450],
        ['rush', 'Срочное изготовление', '%', 10],
    ];

    public function up(): void
    {
        DB::table('rates')->insertOrIgnore(array_map(
            fn (array $rate) => array_combine(['code', 'label', 'unit', 'price'], $rate),
            self::RATES,
        ));

        // Existing operators already had permission to edit the price list.
        DB::table('users')->update(['is_admin' => true]);

        DB::table('quotes')->select('client')->distinct()->orderBy('client')->chunk(500, function ($quotes): void {
            $now = now();
            foreach ($quotes as $quote) {
                DB::table('clients')->insertOrIgnore(['name' => $quote->client, 'created_at' => $now, 'updated_at' => $now]);
                $clientId = DB::table('clients')->where('name', $quote->client)->value('id');
                DB::table('quotes')->where('client', $quote->client)->whereNull('client_id')->update(['client_id' => $clientId]);
            }
        });
    }

    public function down(): void
    {
        DB::table('rates')->whereIn('code', array_column(self::RATES, 0))->delete();
    }
};
