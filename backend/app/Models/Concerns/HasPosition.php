<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

trait HasPosition
{
    protected static function bootHasPosition(): void
    {
        static::creating(function ($model) {
            $model->position ??= (int) static::max('position') + 1;
        });
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    /** يبدّل المحل مع العنصر اللي قبله أو بعده ضمن نفس اللائحة. */
    public function move(string $direction, ?Builder $within = null): void
    {
        DB::transaction(function () use ($direction, $within) {
            $up = $direction === 'up';
            $neighbour = ($within ?? static::query())
                ->where('position', $up ? '<' : '>', $this->position)
                ->orderBy('position', $up ? 'desc' : 'asc')
                ->first();

            if ($neighbour) {
                [$mine, $theirs] = [$this->position, $neighbour->position];
                $this->update(['position' => $theirs]);
                $neighbour->update(['position' => $mine]);
            }
        });
    }
}
