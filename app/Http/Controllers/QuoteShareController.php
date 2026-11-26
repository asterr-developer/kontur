<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuoteShareController
{
    public function issue(Quote $quote)
    {
        DB::transaction(function () use ($quote): void {
            $current = $quote->versionQuery()->reorder()->orderByDesc('version')->lockForUpdate()->firstOrFail();
            abort_unless($current->is($quote) && !$current->isDraft() && $current->decision === null, 409);
            if (!$current->shareIsActive()) {
                $current->update(['share_token' => Str::random(48), 'share_expires_at' => now()->addDays(14)]);
            }
        }, attempts: 3);

        return back()->with('status', 'Ссылка готова. Она действует 14 дней с момента создания.');
    }

    public function revoke(Quote $quote)
    {
        $quote->update(['share_token' => null, 'share_expires_at' => null]);

        return back()->with('status', 'Ссылка отозвана.');
    }

    public function show(string $token)
    {
        $quote = $this->resolve($token);

        return response()->view('public-quote', compact('quote', 'token'))->withHeaders($this->headers());
    }

    public function pdf(string $token, WorkspaceController $workspace)
    {
        return $workspace->pdf($this->resolve($token))->withHeaders($this->headers());
    }

    public function respond(Request $request, string $token)
    {
        $quote = $this->resolve($token);
        $data = $request->validate([
            'decision' => ['required', 'in:accepted,changes'],
            'comment' => ['required_if:decision,changes', 'nullable', 'string', 'max:2000'],
        ], ['comment.required_if' => 'Опишите, что нужно изменить.', 'comment.max' => 'Комментарий должен быть не длиннее 2000 символов.']);

        $saved = Quote::query()->whereKey($quote->id)
            ->where('share_token', $token)->where('share_expires_at', '>', now())
            ->whereNull('decision')->update([
                'decision' => $data['decision'],
                'decision_comment' => $data['decision'] === 'changes' ? $data['comment'] : null,
                'decided_at' => now(),
            ]);

        return redirect()->route('shared.show', $token)
            ->with('status', $saved ? 'Ответ сохранён.' : 'Ответ для этой версии уже сохранён.')
            ->withHeaders($this->headers());
    }

    private function resolve(string $token): Quote
    {
        return Quote::query()->where('share_token', $token)->where('state', 'published')
            ->where('share_expires_at', '>', now())->firstOrFail();
    }

    private function headers(): array
    {
        return [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Referrer-Policy' => 'no-referrer',
        ];
    }
}
