<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use App\Models\Concerns\HasPosition;
use App\Models\Concerns\HasSeasons;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasImage, HasPosition, HasSeasons;

    protected $fillable = ['category_id', 'name', 'image', 'available', 'featured', 'position'];

    protected $attributes = ['available' => true, 'featured' => false];

    protected $casts = ['name' => 'array', 'available' => 'boolean', 'featured' => 'boolean'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function isOrderable(): bool
    {
        return $this->available && $this->inSeason() && $this->category->isOrderable();
    }
}
