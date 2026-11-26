<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClientController
{
    public function index(Request $request)
    {
        $search = $request->validate(['q' => ['nullable', 'string', 'max:120']])['q'] ?? '';

        return view('clients', [
            'clients' => Client::query()->withCount('quotes')
                ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', '%'.$search.'%')
                        ->orWhereLike('phone', '%'.$search.'%')
                        ->orWhereLike('email', '%'.$search.'%');
                }))
                ->orderBy('name')->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function store(Request $request)
    {
        $client = Client::create($this->validated($request));

        return redirect()->route('clients.show', $client)->with('status', 'Клиент добавлен.');
    }

    public function show(Client $client)
    {
        return view('client', ['client' => $client, 'quotes' => $client->quotes()->listing()->latest('id')->paginate(15)]);
    }

    public function update(Request $request, Client $client)
    {
        $client->update($this->validated($request, $client));

        return redirect()->route('clients.show', $client)->with('status', 'Карточка клиента обновлена.');
    }

    private function validated(Request $request, ?Client $client = null): array
    {
        $uniqueName = Rule::unique('clients');
        if ($client) {
            $uniqueName->ignore($client);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:120', $uniqueName],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:180'],
        ], [
            'name.required' => 'Укажите имя или название клиента.',
            'name.unique' => 'Клиент с таким названием уже есть.',
            'email.email' => 'Проверьте адрес электронной почты.',
        ]);
    }
}
