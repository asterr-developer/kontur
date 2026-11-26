<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RateCatalog
{
    public static function all(bool $lock = false): array
    {
        $query = DB::table('rates')->orderBy('code');

        return ($lock ? $query->lockForUpdate() : $query)->get()->keyBy('code')->all();
    }

    public static function revision(array $rates): string
    {
        return hash('sha256', json_encode($rates, JSON_THROW_ON_ERROR));
    }

    public static function update(array $prices, string $revision): void
    {
        DB::transaction(function () use ($prices, $revision): void {
            $rates = self::all(lock: true);
            if (!hash_equals(self::revision($rates), $revision)) {
                throw ValidationException::withMessages([
                    'revision' => 'Прайс уже обновлён. Загрузите файл заново или проверьте актуальные тарифы.',
                ]);
            }

            foreach ($prices as $code => $price) {
                DB::table('rates')->where('code', $code)->update(['price' => $price]);
            }
        }, attempts: 3);
    }
}
