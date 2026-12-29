<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** سطر بالحسابات: مصروف، راتب، حصة شريك، مرتجع، دفعة من زبون، باقي رجعله، أو دين سابق على زبون. */
class AccountEntry extends Model
{
    public const TYPES = [
        'expense' => 'المصاريف',
        'payroll' => 'الرواتب',
        'refund' => 'المرتجعات',
        'payment' => 'دفعة من الزبون',
        'change' => 'الباقي المُعاد للزبون',
        'charge' => 'دين سابق',
        'partner' => 'حصة الشريك',
    ];

    protected $fillable = ['type', 'currency', 'amount', 'entry_date', 'title', 'note', 'reduces_debt', 'customer_id', 'customer_order_id', 'received_amount', 'received_currency', 'rate'];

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

    /** "1,000,000 ل.ل على سعر 89,500" إذا انقبضت أو رجعت بغير عملة الحساب. */
    public function receivedText(): ?string
    {
        return $this->received_currency === null ? null
            : (in_array($this->type, ['refund', 'change']) ? 'أعدنا ' : 'قبضنا ').Money::format($this->received_amount, $this->received_currency).($this->received_currency === $this->currency ? '' : ' على سعر صرف '.number_format($this->rate));
    }

    /** قيمة السطر بالعملتين. اللي على طلب محسوب على سعر الطلب. */
    public function both(): array
    {
        $both = Money::both($this->amount, $this->currency, $this->order?->rate ?? $this->rate);

        // المقبوض بالعملة التانية بيبيّن متل ما هو: 300,000 مش 299,700
        return $this->received_currency === Money::other($this->currency) ? [$this->received_currency => (float) $this->received_amount] + $both : $both;
    }

    public function label(): string
    {
        return $this->type === 'refund'
            ? ($this->reduces_debt ? 'مرتجع خُصم من الدين' : 'مرتجع نقداً')
            : self::TYPES[$this->type];
    }
}
