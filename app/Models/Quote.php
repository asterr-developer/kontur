<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    protected $fillable = [
        'client', 'project', 'width', 'height', 'quantity', 'lines', 'total', 'client_id', 'constructions', 'discount',
        'series_id', 'version', 'state', 'edit_version', 'configuration', 'share_token', 'share_expires_at',
        'decision', 'decision_comment', 'decided_at', 'published_at',
    ];

    protected $attributes = ['state' => 'published', 'version' => 1, 'edit_version' => 0];

    protected function casts(): array
    {
        return [
            'lines' => 'array', 'constructions' => 'array', 'discount' => 'array', 'configuration' => 'array',
            'total' => 'integer', 'share_expires_at' => 'datetime', 'decided_at' => 'datetime', 'published_at' => 'datetime',
        ];
    }

    public function scopeListing(Builder $query): Builder
    {
        return $query->select([
            'id', 'series_id', 'version', 'state', 'client', 'project', 'total',
            'created_at', 'decision', 'share_token', 'share_expires_at',
        ]);
    }

    public function number(): string
    {
        return sprintf('КП-%04d', $this->series_id ?? $this->id)
            .($this->version > 1 ? ' · v'.$this->version : '');
    }

    public function isDraft(): bool
    {
        return $this->state === 'draft';
    }

    public function versionQuery()
    {
        $id = $this->series_id ?? $this->id;

        return self::query()->where(fn ($query) => $query->whereKey($id)->orWhere('series_id', $id));
    }

    public function shareIsActive(): bool
    {
        return !$this->isDraft() && $this->share_token !== null && $this->share_expires_at?->isFuture();
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isDraft() => 'Черновик',
            $this->decision === 'accepted' => 'Согласовано',
            $this->decision === 'changes' => 'Запрошены правки',
            $this->shareIsActive() => 'Ожидает ответа',
            default => 'Выпущено',
        };
    }
}
