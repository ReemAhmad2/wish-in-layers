<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** نسبة الشريك من الربح، ابتداءً من starts_on لحد السطر اللي بعده. */
class PartnerShare extends Model
{
    protected $fillable = ['name', 'percent', 'starts_on'];

    protected $casts = ['starts_on' => 'date:Y-m-d'];

    public function percentText(): string
    {
        return (float) $this->percent.'%';
    }
}
