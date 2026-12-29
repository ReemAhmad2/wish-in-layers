<?php

namespace App\Models;

use App\Models\Concerns\HasPrivateImage;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerOrder extends Model
{
    use HasPrivateImage;

    protected $fillable = ['details', 'ordered_on', 'image', 'amount', 'currency', 'rate'];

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

    /** @param array<int, array> $lines من Till: كلهم على هالطلب وزبونه */
    public function record(array $lines, ?string $date, ?string $note = null): void
    {
        foreach ($lines as $line) {
            $this->entries()->create([...$line, 'currency' => $this->currency, 'customer_id' => $this->customer_id, 'entry_date' => $date, 'note' => $note]);
        }
    }

    /** اللي دفعه الزبون، بعد ما ننقّص الباقي اللي رجعله. */
    public function paid(): float
    {
        return $this->total('payment') - $this->total('change');
    }

    /** المطلوب بعد على هالطلب، بعملته. */
    public function due(): float
    {
        return round((float) $this->amount - $this->paid() - (float) $this->entries->where('reduces_debt', true)->sum(fn ($e) => (float) $e->amount), 2);
    }

    /** السعر بالعملتين، على سعر صرف الطلب. */
    public function both(): array
    {
        return Money::both($this->amount, $this->currency, $this->rate);
    }

    /** المطلوب بالعملتين. اللي اندفع بالعملة التانية بينقص متل ما هو، حتى يطلع 600,000 مش 600,300. */
    public function dueBoth(): array
    {
        $other = Money::other($this->currency);
        $left = $this->both()[$other];
        foreach ($this->entries as $entry) {
            if ($entry->type === 'refund' && ! $entry->reduces_debt) {
                continue;
            }
            $worth = $entry->received_currency === $other ? (float) $entry->received_amount : Money::convert($entry->amount, $other, $this->rate);
            $left += $entry->type === 'change' ? $worth : -$worth;
        }
        $due = max($this->due(), 0);

        return [$this->currency => $due, $other => $due > 0 ? max(round($left, 2), 0) : 0.0];
    }

    private function total(string $type): float
    {
        return round((float) $this->entries->where('type', $type)->sum(fn ($e) => (float) $e->amount), 2);
    }

    public function imageUrl(): ?string
    {
        return $this->image ? route('admin.orders.photo', [$this, 'v' => substr(md5($this->image), 0, 8)]) : null;
    }
}
