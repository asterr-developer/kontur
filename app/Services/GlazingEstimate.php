<?php

namespace App\Services;

class GlazingEstimate
{
    public const TYPES = [
        'type_window' => 'Окно',
        'type_partition' => 'Стеклянная перегородка',
        'type_facade' => 'Фасадная секция',
    ];

    public const PROFILES = ['profile_pvc', 'profile_aluminium'];
    public const GLAZING = ['glass_double', 'glass_energy'];
    public const HARDWARE = ['hardware', 'hardware_reinforced'];
    public const WORK = ['installation', 'seal', 'rush'];
    public const ORDER_SERVICES = ['measurement', 'delivery'];

    public static function calculate(array $items, array $services, string $discountType, int $discountValue, array $rates): array
    {
        $constructions = [];
        $lines = [];

        foreach (array_values($items) as $index => $item) {
            $area = $item['width'] * $item['height'] * $item['quantity'];
            $perimeter = 2 * ($item['width'] + $item['height']) * $item['quantity'];
            $constructions[] = [
                'type' => self::TYPES[$item['type']] ?? 'Остекление',
                'width' => (int) $item['width'],
                'height' => (int) $item['height'],
                'quantity' => (int) $item['quantity'],
                'area' => $area / 1_000_000,
            ];

            $codes = array_filter([$item['type'], $item['profile'], $item['glass'], $item['hardware']]);
            $work = $item['work'] ?? [];
            $regularCodes = [...$codes, ...array_diff($work, ['rush'])];
            $base = 0;
            foreach ($regularCodes as $code) {
                [$volume, $divisor] = match ($rates[$code]->unit) {
                    'м²' => [$area, 1_000_000],
                    'пог. м' => [$perimeter, 1_000],
                    default => [(int) $item['quantity'], 1],
                };
                $line = self::line($rates[$code], $volume, $divisor, $index);
                $base += $line['amount'];
                $lines[] = $line;
            }
            if (in_array('rush', $work, true)) {
                $rate = $rates['rush'];
                $lines[] = [
                    ...self::line($rate, $base, 100, $index),
                    'quantity' => $base,
                    'unit' => '₽',
                    'price_unit' => '%',
                ];
            }
        }

        foreach ($services as $code) {
            $lines[] = self::line($rates[$code], 1, 1, null);
        }

        $subtotal = array_sum(array_column($lines, 'amount'));
        $discountAmount = $discountType === 'percent'
            ? self::rounded($subtotal * $discountValue, 100)
            : min($subtotal, $discountValue);

        return [
            'constructions' => $constructions,
            'lines' => $lines,
            'discount' => ['type' => $discountType, 'value' => $discountValue, 'amount' => $discountAmount, 'subtotal' => $subtotal],
            'total' => $subtotal - $discountAmount,
        ];
    }

    private static function line(object $rate, int $volume, int $divisor, ?int $group): array
    {
        return [
            'group' => $group,
            'label' => $rate->label,
            'unit' => $rate->unit,
            'price' => (int) $rate->price,
            'quantity' => $volume / $divisor,
            'amount' => self::rounded($volume * (int) $rate->price, $divisor),
        ];
    }

    private static function rounded(int $numerator, int $divisor): int
    {
        return intdiv($numerator + intdiv($divisor, 2), $divisor);
    }
}
