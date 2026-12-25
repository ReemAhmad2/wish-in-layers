<?php

namespace App\Models;

use App\Models\Concerns\HasPrivateImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerOrder extends Model
{
    use HasPrivateImage;

    protected $fillable = ['details', 'ordered_on', 'image'];

    protected $casts = ['ordered_on' => 'date:Y-m-d'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? route('admin.orders.photo', [$this, 'v' => substr(md5($this->image), 0, 8)]) : null;
    }
}
