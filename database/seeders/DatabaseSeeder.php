<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $rates = [
            ['profile_pvc', 'ПВХ 70 мм', 'м²', 6900],
            ['profile_aluminium', 'Тёплый алюминий', 'м²', 11500],
            ['glass_double', 'Двухкамерный 40 мм', 'м²', 3900],
            ['glass_energy', 'Энергосберегающий 44 мм', 'м²', 5200],
            ['hardware', 'Комплект фурнитуры', 'шт.', 1800],
            ['installation', 'Монтаж', 'м²', 2300],
            ['measurement', 'Выезд на замер', 'за заказ', 1500],
            ['delivery', 'Доставка', 'за заказ', 2100],
        ];

        DB::table('rates')->insertOrIgnore(array_map(
            fn (array $rate) => array_combine(['code', 'label', 'unit', 'price'], $rate),
            $rates,
        ));
    }
}
