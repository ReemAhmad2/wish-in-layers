<?php

namespace App\Models;

use App\Models\Concerns\HasPrivateImage;
use App\Support\Money;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasPrivateImage;

    protected $fillable = ['name', 'phone', 'image'];

    protected static function booted(): void
    {
        static::saving(fn ($customer) => $customer->phone_key = self::phoneKey($customer->phone));
        // وحدة وحدة، حتى تنمحى صورها كمان
        static::deleting(fn ($customer) => $customer->orders->each->delete());
    }

    public function orders(): HasMany
    {
        return $this->hasMany(CustomerOrder::class)->orderByDesc('ordered_on')->orderByDesc('id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(AccountEntry::class);
    }

    /** إله طلبات بسعر أو حركات بالحسابات: محيه بيغيّر الأرباح القديمة. */
    public function hasAccounts(): bool
    {
        return $this->entries()->exists() || $this->orders()->whereNotNull('amount')->exists();
    }

    /** نفس الرقم ما بينضاف مرتين. */
    public static function phoneRule(?int $exceptId = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($exceptId) {
            $key = self::phoneKey($value);
            if (strlen((string) $key) < 6) {
                return $fail('تحقق من رقم الهاتف، الصيغة غير صحيحة.');
            }
            $other = self::where('phone_key', $key)->whereKeyNot($exceptId ?? 0)->first();
            if ($other) {
                $fail('هذا الرقم مسجّل مسبقاً باسم «'.$other->name.'». ابحث عنه في الزبائن وأضف الطلب إلى صفحته.');
            }
        };
    }

    /** أرقام بس: "٠٣ ١٢٣ ٤٥٦" و "+961 3 123 456" بيطلعوا نفس الشي. */
    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/^00/', '', preg_replace('/\D/', '', Money::digits((string) $phone)));
        if (strlen($digits) > 8) {
            $digits = preg_replace('/^961/', '', $digits);
        }

        return ltrim($digits, '0') ?: null;
    }

    public function whatsappUrl(): ?string
    {
        if (! $this->phone_key) {
            return null;
        }

        return 'https://wa.me/'.(strlen($this->phone_key) > 8 ? '' : '961').$this->phone_key;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? route('admin.customers.photo', [$this, 'v' => substr(md5($this->image), 0, 8)]) : null;
    }

    public static function timesText(int $count): string
    {
        return match (true) {
            $count === 0 => 'لا توجد طلبات بعد',
            $count === 1 => 'طلب مرة واحدة',
            $count === 2 => 'طلب مرتين',
            $count <= 10 => "طلب $count مرات",
            default => "طلب $count مرة",
        };
    }
}
