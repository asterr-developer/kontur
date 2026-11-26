<?php

namespace App\Http\Controllers;

use App\Services\RateCatalog;
use App\Services\RateWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RateImportController
{
    public function template(RateWorkbook $workbook)
    {
        $path = tempnam(sys_get_temp_dir(), 'kontur-rates-');
        abort_if($path === false, 500);

        try {
            $workbook->write($path, RateCatalog::all());
        } catch (RuntimeException $error) {
            unlink($path);
            throw $error;
        }

        return response()->download($path, 'kontur-rates.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function preview(Request $request, RateWorkbook $workbook)
    {
        $request->session()->forget('rates_import');
        $data = $request->validate(
            ['workbook' => ['required', 'file', 'extensions:xlsx', 'max:2048']],
            ['workbook.required' => 'Выберите файл Excel.', 'workbook.extensions' => 'Загрузите файл с расширением .xlsx.', 'workbook.max' => 'Допустимый размер файла — 2 МБ.'],
        );

        try {
            $rows = $workbook->read($data['workbook']->getPathname());
        } catch (RuntimeException $error) {
            throw ValidationException::withMessages(['workbook' => $error->getMessage()]);
        }

        $rates = RateCatalog::all();
        $changes = [];
        $errors = [];
        $seen = [];
        foreach ($rows as [$row, $code, $price]) {
            if (!isset($rates[$code])) {
                $errors[] = "Строка {$row}: неизвестный код «{$code}».";
            } elseif (isset($seen[$code])) {
                $errors[] = "Строка {$row}: код «{$code}» повторяется.";
            } elseif (!preg_match('/^[0-9]{1,7}$/D', $price) || (int) $price > ($code === 'rush' ? 100 : 1000000)) {
                $errors[] = "Строка {$row}: укажите целый тариф в допустимом диапазоне.";
            } elseif ((int) $price !== (int) $rates[$code]->price) {
                $changes[$code] = [
                    'label' => $rates[$code]->label, 'unit' => $rates[$code]->unit,
                    'old' => (int) $rates[$code]->price, 'new' => (int) $price,
                ];
            }
            $seen[$code] = true;
        }

        if ($errors) {
            throw ValidationException::withMessages(['workbook' => $errors]);
        }
        if (!$changes) {
            return redirect()->route('rates.index')->with('status', 'Цены в файле совпадают с текущим прайсом.');
        }

        $request->session()->put('rates_import', [
            'token' => Str::random(40),
            'revision' => RateCatalog::revision($rates),
            'changes' => $changes,
            'expires' => now()->addMinutes(30)->getTimestamp(),
        ]);

        return redirect()->route('rates.index');
    }

    public function apply(Request $request)
    {
        $data = $request->validate(['token' => ['required', 'string', 'size:40']]);
        $preview = $request->session()->get('rates_import');

        if (!$preview || $preview['expires'] <= now()->getTimestamp() || !hash_equals($preview['token'], $data['token'])) {
            throw ValidationException::withMessages(['workbook' => 'Предпросмотр истёк. Загрузите файл снова.']);
        }

        $request->session()->forget('rates_import');
        RateCatalog::update(array_map(fn (array $change) => $change['new'], $preview['changes']), $preview['revision']);

        return redirect()->route('rates.index')->with('status', 'Импорт применён. Обновлено позиций: '.count($preview['changes']).'.');
    }
}
