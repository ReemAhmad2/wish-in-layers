<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** محتوى الصفحات: سطر لكل قسم (hero, contact, labels...) وقيمته JSON حسب config/site.php. */
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    public static function section(string $key): array
    {
        return static::find($key)?->value ?? [];
    }
}
