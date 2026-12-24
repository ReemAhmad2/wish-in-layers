<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasSeasons;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasImage, HasPosition, HasSeasons;

    protected $fillable = ['key', 'name', 'image', 'available', 'position'];

    protected $attributes = ['available' => true];

    protected $casts = ['name' => 'array', 'available' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (self $category) => $category->key ??= 'c'.Str::lower(Str::random(8)));
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class)->ordered();
    }

    public function isOrderable(): bool
    {
        return $this->available && $this->inSeason();
    }
}
