<?php

namespace App\Models\Concerns;

use App\Models\Season;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasSeasons
{
    protected static function bootHasSeasons(): void
    {
        static::deleting(fn ($model) => $model->seasons()->detach());
    }

    public function seasons(): MorphToMany
    {
        return $this->morphToMany(Season::class, 'seasonable')->orderBy('position');
    }

    /** بلا موسم = كل السنة. مع موسم = لازم يكون واحد من مواسمه شغّال. */
    public function inSeason(): bool
    {
        return $this->seasons->isEmpty() || $this->seasons->contains('active', true);
    }
}
