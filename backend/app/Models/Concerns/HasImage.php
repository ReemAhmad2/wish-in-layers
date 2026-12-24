<?php

namespace App\Models\Concerns;

use App\Support\Images;

trait HasImage
{
    protected static function bootHasImage(): void
    {
        static::updated(function ($model) {
            if ($model->wasChanged('image')) {
                Images::delete($model->getPrevious()['image'] ?? null);
            }
        });
        static::deleted(fn ($model) => Images::delete($model->image));
    }

    public function imageUrl(): string
    {
        return Images::url($this->image);
    }
}
