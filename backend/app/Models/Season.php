<?php

namespace App\Models;

use App\Models\Concerns\HasPosition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Season extends Model
{
    use HasPosition;

    protected $fillable = ['key', 'name', 'icon', 'active', 'position'];

    protected $attributes = ['active' => false, 'icon' => 'star'];

    protected $casts = ['name' => 'array', 'active' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(fn (self $season) => $season->key ??= 's'.Str::lower(Str::random(8)));
    }

    /** @return array{label: string, color: string, path: string} */
    public function iconData(): array
    {
        return config("site.icons.{$this->icon}") ?? config('site.icons.star');
    }
}
