<?php

namespace App\Models;

use App\Models\Concerns\HasPrivateImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    use HasPrivateImage;

    protected $fillable = ['details', 'ordered_on', 'image', 'amount', 'currency'];

    protected $casts = ['ordered_on' => 'date:Y-m-d'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** الدفعات والمرتجعات المسجّلة على هذا الطلب. */
    public function entries(): HasMany
    {
        return $this->hasMany(AccountEntry::class)->orderBy('entry_date')->orderBy('id');
    }

    public function imageUrl(): ?string
    {
        return $this->image ? route('admin.orders.photo', [$this, 'v' => substr(md5($this->image), 0, 8)]) : null;
    }
}
