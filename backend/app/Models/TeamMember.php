<?php

namespace App\Models;

use App\Models\Concerns\HasImage;
use App\Models\Concerns\HasPosition;
use Illuminate\Database\Eloquent\Model;

class TeamMember extends Model
{
    use HasImage, HasPosition;

    protected $fillable = ['name', 'role', 'bio', 'image', 'cutout', 'color', 'position'];

    protected $attributes = ['color' => 'pink', 'cutout' => false];

    /** cutout: الصورة خلفيتها شفافة، فالشخص بيطلع من فوق الخلفية الملوّنة. */
    protected $casts = ['name' => 'array', 'role' => 'array', 'bio' => 'array', 'cutout' => 'boolean'];

    public function colorHex(): string
    {
        return (config("site.team_colors.{$this->color}") ?? config('site.team_colors.pink'))['hex'];
    }
}
