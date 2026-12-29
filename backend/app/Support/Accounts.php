<?php

namespace App\Support;

use App\Models\AccountEntry;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PartnerShare;
use Illuminate\Support\Collection;

/**
 * حساب واحد للمحل، وكل رقم معروض بالدولار وبالليرة: ['usd' => .., 'lbp' => ..] هني نفس المبلغ، مش مبلغين.
 * كل سطر بيتحوّل على سعر الصرف المحفوظ معه. الصندوق والديون بس بيضلوا بالعملة الفعلية.
 * كل شي حسب التاريخ اللي حطه المستخدم، ولا مرة حسب created_at.
 */
class Accounts
{
    /**
     * الربح = المبيعات (سعر الطلبات) − المرتجعات − المصاريف − الرواتب.
     * الدفعات والديون السابقة ما بتدخل بالربح، لأن سعر الطلب محسوب من يوم الطلب.
     */
    public function report(Period $period): array
    {
        $orders = $this->orders($period);
        $entries = $this->entries($period);

        $months = $orders->map(fn ($o) => $o->ordered_on)->concat($entries->whereIn('type', ['refund', 'expense', 'payroll'])->map(fn ($e) => $e->entry_date))
            ->map(fn ($date) => $date->format('Y-m'))->unique()->sort()->values();

        return [
            ...$this->profit($orders, $entries),
            'partnerShare' => $this->partnerShare($period),
            'orders' => $orders->count(),
            'months' => $months->mapWithKeys(fn ($month) => [$month => $this->profit(
                $orders->filter(fn ($o) => $o->ordered_on->format('Y-m') === $month),
                $entries->filter(fn ($e) => $e->entry_date->format('Y-m') === $month),
            )]),
            'expenseGroups' => $this->groups($entries->where('type', 'expense')),
            'payrollGroups' => $this->groups($entries->where('type', 'payroll')),
            'cash' => $this->cash($entries),
            'receivable' => $this->total($this->balances($period->to)),
        ];
    }

    /**
     * حصة الشريك: كل مبلغ على النسبة اللي كانت ماشية بتاريخه. مش مصروف، فما بتنقّص الربح نفسه.
     * الخسارة كمان إله منها نسبته، فبتنخصم من حصصه.
     */
    public function partnerShare(Period $period): array
    {
        $shares = PartnerShare::orderByDesc('starts_on')->get()->map(fn ($s) => [$s->starts_on->format('Y-m-d'), (float) $s->percent]);
        if ($shares->isEmpty()) {
            return ['usd' => 0.0, 'lbp' => 0.0];
        }
        $part = fn ($date) => ($shares->first(fn ($s) => $s[0] <= $date->format('Y-m-d'))[1] ?? 0) / 100;

        return self::minus(
            $this->sum($this->orders($period), fn ($o) => $part($o->ordered_on)),
            $this->sum($this->entries($period)->whereIn('type', ['refund', 'expense', 'payroll']), fn ($e) => $part($e->entry_date)),
        );
    }

    /** كل اللي إله من أول الشراكة، ناقص اللي أخده. */
    public function partnerBalance(string $until): array
    {
        $all = new Period('2000-01-01', $until);
        $earned = $this->partnerShare($all);
        $paid = $this->sum($this->entries($all)->where('type', 'partner'));

        return ['earned' => $earned, 'paid' => $paid, 'balance' => self::minus($earned, $paid)];
    }

    /**
     * الباقي على كل زبون بكل عملة: + طلبات وديون سابقة، − دفعات ومرتجعات مخصومة من الدين.
     *
     * @return Collection<int, array{usd: float, lbp: float}>
     */
    public function balances(?string $until = null, ?Customer $customer = null): Collection
    {
        return $this->movements($until, $customer)->groupBy('customer_id')->map(fn ($rows) => [
            'usd' => round($rows->where('currency', 'usd')->sum('change'), 2),
            'lbp' => round($rows->where('currency', 'lbp')->sum('change'), 2),
        ]);
    }

    /** مجموع الديون بالعملتين، على سعر الصرف الحالي: هيك الدين المسكّر بيضل صفر لو تغيّر السعر. */
    public function total(iterable $balances): array
    {
        [$usd, $lbp, $rate] = [collect($balances)->sum('usd'), collect($balances)->sum('lbp'), Rate::current()];

        return ['usd' => round($usd + $lbp / $rate, 2), 'lbp' => round($lbp + $usd * $rate)];
    }

    /** كشف حساب زبون: كل حركة والرصيد بعدها، الأقدم أولاً. */
    public function statement(Customer $customer): Collection
    {
        $left = ['usd' => 0, 'lbp' => 0];

        return $this->movements(null, $customer)
            ->sort(fn ($a, $b) => [$a['date'], $a['order']] <=> [$b['date'], $b['order']])->values()
            ->map(function ($row) use (&$left) {
                $left[$row['currency']] = round($left[$row['currency']] + $row['change'], 2);

                return [...$row, 'balance' => $left];
            });
    }

    private function movements(?string $until, ?Customer $customer): Collection
    {
        $scope = fn ($query, $column) => $query->when($until, fn ($q) => $q->whereDate($column, '<=', $until))
            ->when($customer, fn ($q) => $q->where('customer_id', $customer->id))->orderBy('id')->get();

        $orders = $scope(CustomerOrder::whereNotNull('amount'), 'ordered_on')->toBase()->map(fn ($order) => [
            'customer_id' => $order->customer_id, 'date' => $order->ordered_on->format('Y-m-d'), 'order' => 0, 'currency' => $order->currency,
            'label' => 'طلب', 'note' => $order->details, 'change' => (float) $order->amount,
        ]);
        $entries = $scope(AccountEntry::whereNotNull('customer_id')->where(fn ($q) => $q
            ->whereIn('type', ['payment', 'change', 'charge'])
            ->orWhere(fn ($q) => $q->where('type', 'refund')->where('reduces_debt', true))), 'entry_date')
            ->toBase()->map(fn ($entry) => [
                'customer_id' => $entry->customer_id, 'date' => $entry->entry_date->format('Y-m-d'), 'currency' => $entry->currency,
                'order' => match ($entry->type) {
                    'charge' => 0, 'change' => 2, default => 1
                },
                'label' => $entry->label(), 'note' => implode(' - ', array_filter([$entry->receivedText(), $entry->note])),
                'change' => (float) $entry->amount * (in_array($entry->type, ['charge', 'change']) ? 1 : -1),
            ]);

        return $orders->concat($entries);
    }

    /** المصاري الفعلية اللي فاتت وطلعت، كل عملة لحال. */
    private function cash(Collection $entries): array
    {
        $cash = [];
        foreach (array_keys(Money::CURRENCIES) as $unit) {
            $moved = $entries->where('type', '!=', 'charge')->where('reduces_debt', false)
                ->filter(fn ($e) => ($e->received_currency ?? $e->currency) === $unit);
            $sum = fn ($rows) => round((float) $rows->sum(fn ($e) => (float) ($e->received_amount ?? $e->amount)), 2);
            [$in, $out] = [$sum($moved->where('type', 'payment')), $sum($moved->where('type', '!=', 'payment'))];
            $cash[$unit] = ['in' => $in, 'out' => $out, 'net' => round($in - $out, 2)];
        }

        return $cash;
    }

    private function profit(Collection $orders, Collection $entries): array
    {
        $sales = $this->sum($orders);
        $refunds = $this->sum($entries->where('type', 'refund'));
        $expenses = $this->sum($entries->where('type', 'expense'));
        $payroll = $this->sum($entries->where('type', 'payroll'));

        return compact('sales', 'refunds', 'expenses', 'payroll') + ['profit' => self::minus($sales, $refunds, $expenses, $payroll)];
    }

    private function groups(Collection $entries): Collection
    {
        return $entries->groupBy('title')->map(fn ($group) => $this->sum($group))->sortByDesc('usd');
    }

    /** مجموع السطور بالعملتين. التقريب بالآخر بس. */
    public function sum(Collection $rows, ?callable $part = null): array
    {
        $sum = ['usd' => 0, 'lbp' => 0];
        foreach ($rows as $row) {
            $amount = (float) $row->amount * ($part ? $part($row) : 1);
            // المرتجع على سعر طلبه، حتى مرتجع الطلب كله يلغيه تماماً
            $rate = $row instanceof AccountEntry ? ($row->order?->rate ?? $row->rate) : $row->rate;
            $sum['usd'] += $row->currency === 'usd' ? $amount : $amount / $rate;
            $sum['lbp'] += $row->currency === 'lbp' ? $amount : $amount * $rate;
        }

        return ['usd' => round($sum['usd'], 2), 'lbp' => round($sum['lbp'])];
    }

    public static function minus(array $from, array ...$others): array
    {
        return [
            'usd' => round($from['usd'] - array_sum(array_column($others, 'usd')), 2),
            'lbp' => round($from['lbp'] - array_sum(array_column($others, 'lbp'))),
        ];
    }

    private function orders(Period $period): Collection
    {
        return $period->apply(CustomerOrder::whereNotNull('amount'), 'ordered_on')->get();
    }

    private function entries(Period $period): Collection
    {
        return $period->apply(AccountEntry::with('order'), 'entry_date')->get();
    }
}
