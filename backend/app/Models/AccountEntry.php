<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** سطر بالحسابات: مصروف، راتب، مرتجع، دفعة من زبون، أو دين سابق على زبون. */
class AccountEntry extends Model
{
    public const TYPES = [
        'expense' => 'المصاريف',
        'payroll' => 'الرواتب',
        'refund' => 'المرتجعات',
        'payment' => 'دفعة من الزبون',
        'charge' => 'دين سابق',
    ];

    protected $fillable = ['type', 'currency', 'amount', 'entry_date', 'title', 'note', 'reduces_debt', 'customer_id', 'customer_order_id'];

    protected $attributes = ['reduces_debt' => false];

    protected $casts = ['entry_date' => 'date:Y-m-d', 'reduces_debt' => 'boolean'];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(CustomerOrder::class, 'customer_order_id');
    }

    public function label(): string
    {
        return $this->type === 'refund'
            ? ($this->reduces_debt ? 'مرتجع خُصم من الدين' : 'مرتجع نقداً')
            : self::TYPES[$this->type];
    }
}
