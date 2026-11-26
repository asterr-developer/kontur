<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Quote;
use App\Services\GlazingEstimate;
use App\Services\RateCatalog;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkspaceController
{
    public function calculator(Request $request, ?Quote $quote = null)
    {
        $rates = RateCatalog::all();

        abort_if($quote && !$quote->isDraft(), 409);

        return view('calculator', [
            'draft' => $quote,
            'rates' => $rates,
            'revision' => RateCatalog::revision($rates),
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'selectedClient' => $quote?->client_id ?? $request->integer('client'),
        ]);
    }

    public function preview(Request $request)
    {
        return response()->json($this->calculate($this->validateCalculation($request)));
    }

    public function store(Request $request, ?Quote $quote = null)
    {
        $intent = $request->validate([
            'intent' => ['sometimes', 'in:draft,publish'],
            'edit_version' => [$quote ? 'required' : 'nullable', 'integer', 'min:0'],
        ]);
        $draft = ($intent['intent'] ?? 'publish') === 'draft';
        $data = $this->validateCalculation($request);
        $contact = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client' => [$draft ? 'nullable' : 'required_without:client_id', 'nullable', 'string', 'max:120'],
            'project' => [$draft ? 'nullable' : 'required', 'string', 'max:160'],
        ], [
            'client.required_without' => 'Выберите клиента или введите имя нового.',
            'client_id.exists' => 'Выберите клиента из списка.',
            'project.required' => 'Укажите объект.',
        ]);

        $savedQuote = DB::transaction(function () use ($quote, $draft, $intent, $data, $contact): Quote {
            $result = $this->calculate($data);
            $client = isset($contact['client_id']) ? Client::findOrFail($contact['client_id']) : null;
            if (!$draft && !$client) {
                $client = Client::firstOrCreate(['name' => $contact['client']]);
            }

            $values = [
                ...$result,
                'client_id' => $client?->id,
                'client' => $client?->name ?? ($contact['client'] ?? ''),
                'project' => $contact['project'] ?? '',
                'configuration' => collect($data)->only('items', 'services', 'discount_type', 'discount_value')->all(),
                'state' => $draft ? 'draft' : 'published',
                'published_at' => $draft ? null : now(),
                ...collect(reset($data['items']))->only('width', 'height', 'quantity')->all(),
            ];

            if (!$quote) {
                return Quote::create($values);
            }

            $replacement = (new Quote)->forceFill([...$values, 'edit_version' => (int) $intent['edit_version'] + 1]);
            $saved = Quote::query()->whereKey($quote->id)->where('state', 'draft')
                ->where('edit_version', $intent['edit_version'])->update(array_intersect_key($replacement->getAttributes(), $values + ['edit_version' => true]));
            if (!$saved) {
                abort(409, 'Черновик уже изменён. Откройте его заново.');
            }

            if (!$draft) {
                $quote->versionQuery()->whereKeyNot($quote->id)->whereNotNull('share_token')
                    ->update(['share_token' => null, 'share_expires_at' => null]);
            }

            return $quote->refresh();
        }, attempts: 3);

        return redirect()->route('quotes.show', $savedQuote)
            ->with('status', $draft ? 'Черновик сохранён.' : 'Предложение выпущено.');
    }

    public function newVersion(Quote $quote)
    {
        $draft = DB::transaction(function () use ($quote): Quote {
            $latest = $quote->versionQuery()->orderByDesc('version')->lockForUpdate()->firstOrFail();
            if ($latest->isDraft()) {
                return $latest;
            }
            abort_unless($latest->is($quote), 409, 'Откройте последнюю версию предложения.');

            $copy = $latest->replicate([
                'share_token', 'share_expires_at', 'decision', 'decision_comment', 'decided_at', 'published_at',
            ]);
            $copy->fill([
                'series_id' => $latest->series_id ?? $latest->id,
                'version' => $latest->version + 1,
                'state' => 'draft',
                'edit_version' => 0,
                'configuration' => $latest->configuration ?? $this->legacyConfiguration($latest),
            ])->save();

            return $copy;
        }, attempts: 3);

        return redirect()->route('quotes.edit', $draft);
    }

    private function legacyConfiguration(Quote $quote): array
    {
        $rates = RateCatalog::all();
        $labels = array_column($quote->lines, 'label');
        $matched = fn (array $codes): array => array_values(array_filter(
            $codes, fn (string $code) => in_array($rates[$code]->label, $labels, true),
        ));

        return [
            'items' => [[
                'type' => array_key_first(GlazingEstimate::TYPES),
                'width' => $quote->width, 'height' => $quote->height, 'quantity' => $quote->quantity,
                'profile' => $matched(GlazingEstimate::PROFILES)[0] ?? GlazingEstimate::PROFILES[0],
                'glass' => $matched(GlazingEstimate::GLAZING)[0] ?? GlazingEstimate::GLAZING[0],
                'hardware' => $matched(GlazingEstimate::HARDWARE)[0] ?? GlazingEstimate::HARDWARE[0],
                'work' => $matched(GlazingEstimate::WORK),
            ]],
            'services' => $matched(GlazingEstimate::ORDER_SERVICES),
            'discount_type' => $quote->discount['type'] ?? 'percent',
            'discount_value' => $quote->discount['value'] ?? 0,
        ];
    }

    private function calculate(array $data): array
    {
        $rates = RateCatalog::all();

        if (!hash_equals(RateCatalog::revision($rates), $data['revision'])) {
            throw ValidationException::withMessages([
                'revision' => 'Прайс изменился. Проверьте обновлённую сумму и сохраните КП снова.',
            ]);
        }

        return GlazingEstimate::calculate(
            $data['items'],
            $data['services'] ?? [],
            $data['discount_type'],
            (int) $data['discount_value'],
            $rates,
        );
    }

    private function validateCalculation(Request $request): array
    {
        $dimensions = [
            'width' => ['required', 'integer', 'between:300,4000'],
            'height' => ['required', 'integer', 'between:300,4000'],
            'quantity' => ['required', 'integer', 'between:1,50'],
            'profile' => ['required', Rule::in(GlazingEstimate::PROFILES)],
            'glass' => ['required', Rule::in(GlazingEstimate::GLAZING)],
        ];
        $messages = [
            'required' => 'Заполните поле «:attribute».',
            'between.numeric' => 'Поле «:attribute» должно быть от :min до :max.',
            'integer' => 'Поле «:attribute» должно быть целым числом.',
            'in' => 'Выберите позицию из прайса.',
            'items.max' => 'Допустимо до 20 конструкций в одном КП.',
            'discount_value.max' => 'Проверьте размер скидки.',
        ];
        $attributes = ['width' => 'Ширина', 'height' => 'Высота', 'quantity' => 'Количество'];
        $revision = ['required', 'string', 'size:64'];

        if (!$request->has('items') && $request->has('width') && !$request->routeIs('quotes.preview')) {
            $legacy = $request->validate([
                ...$dimensions,
                'extras' => ['sometimes', 'array', 'max:3'],
                'extras.*' => ['required', 'distinct', Rule::in(['installation', ...GlazingEstimate::ORDER_SERVICES])],
                'revision' => $revision,
            ], $messages, $attributes);
            $extras = $legacy['extras'] ?? [];

            return [
                'revision' => $legacy['revision'],
                'items' => [[...$legacy, 'type' => null, 'hardware' => 'hardware', 'work' => array_intersect($extras, ['installation'])]],
                'services' => array_intersect($extras, GlazingEstimate::ORDER_SERVICES),
                'discount_type' => 'fixed',
                'discount_value' => 0,
            ];
        }

        return $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*' => ['required', 'array:type,width,height,quantity,profile,glass,hardware,work'],
            ...collect($dimensions)->mapWithKeys(fn ($rules, $field) => ['items.*.'.$field => $rules])->all(),
            'items.*.type' => ['required', Rule::in(array_keys(GlazingEstimate::TYPES))],
            'items.*.hardware' => ['required', Rule::in(GlazingEstimate::HARDWARE)],
            'items.*.work' => ['sometimes', 'array', 'list', 'max:3', function ($attribute, $value, $fail): void {
                if (is_array($value) && count(array_unique($value, SORT_REGULAR)) !== count($value)) {
                    $fail('Каждую работу можно выбрать один раз для конструкции.');
                }
            }],
            'items.*.work.*' => ['required', Rule::in(GlazingEstimate::WORK)],
            'services' => ['sometimes', 'array', 'list', 'max:2'],
            'services.*' => ['required', 'distinct', Rule::in(GlazingEstimate::ORDER_SERVICES)],
            'discount_type' => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'integer', 'min:0', $request->input('discount_type') === 'percent' ? 'max:100' : 'max:1000000000000'],
            'revision' => $revision,
        ], $messages, [
            ...collect($attributes)->mapWithKeys(fn ($label, $field) => ['items.*.'.$field => $label])->all(),
            'items' => 'Конструкции',
            'discount_value' => 'Скидка',
        ]);
    }

    public function history()
    {
        return view('history', ['quotes' => Quote::listing()->latest('id')->paginate(15)]);
    }

    public function show(Quote $quote)
    {
        return view('quote', ['quote' => $quote, 'versions' => $quote->versionQuery()->listing()->orderBy('version')->get()]);
    }

    public function pdf(Quote $quote)
    {
        abort_if($quote->isDraft(), 404);

        $html = view('pdf', compact('quote'))->render();
        $fingerprint = hash('sha256', $html);
        $cacheKey = 'quote-pdf:v1:'.$quote->id;
        $cached = Cache::get($cacheKey);

        if (($cached['fingerprint'] ?? null) !== $fingerprint) {
            $pdf = new Dompdf(new Options(['defaultFont' => 'DejaVu Sans', 'isRemoteEnabled' => false]));
            $pdf->loadHtml($html, 'UTF-8');
            $pdf->setPaper('A4');
            $pdf->render();
            $cached = ['fingerprint' => $fingerprint, 'data' => $pdf->output()];
            Cache::put($cacheKey, $cached, now()->addDay());
        }

        return response($cached['data'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="quote-'.$quote->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function rates()
    {
        $rates = RateCatalog::all();

        return view('rates', ['rates' => $rates, 'revision' => RateCatalog::revision($rates)]);
    }

    public function updateRates(Request $request)
    {
        $rates = RateCatalog::all();
        $codes = array_keys($rates);
        $data = $request->validate([
            'revision' => ['required', 'string', 'size:64'],
            'prices' => ['required', 'array:'.implode(',', $codes), 'required_array_keys:'.implode(',', $codes)],
            'prices.*' => ['required', 'integer', 'between:0,1000000'],
            'prices.rush' => ['required', 'integer', 'between:0,100'],
        ], [
            'prices.*.required' => 'Заполните все тарифы.',
            'prices.*.integer' => 'Введите целые суммы в рублях.',
            'prices.*.between' => 'Проверьте допустимый диапазон тарифов.',
        ]);

        RateCatalog::update($data['prices'], $data['revision']);

        return redirect()->route('rates.index')->with('status', 'Прайс обновлён.');
    }
}
