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

    /**
     * يرتّب هالعناصر حسب اللائحة. بياخدوا نفس المحلات اللي كانوا فيها،
     * فترتيب جزء (أصناف قسم واحد مثلاً) ما بيأثر عالباقي.
     *
     * @param  array<int, int>  $ids
     */
    public static function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            $items = static::whereKey($ids)->ordered()->lockForUpdate()->get()->keyBy('id');
            $places = $items->pluck('position')->values();
            $order = collect($ids)->filter(fn ($id) => $items->has($id))->values();

            foreach ($order as $i => $id) {
                $items[$id]->update(['position' => $places[$i]]);
            }
        });
    }
}
