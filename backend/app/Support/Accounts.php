<?php

namespace App\Support;

use App\Models\AccountEntry;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PartnerShare;
use Illuminate\Support\Collection;

/** حسابات عملة وحدة. كل شي حسب التاريخ اللي حطه المستخدم، ولا مرة حسب created_at. */
class Accounts
{
    public function __construct(private string $currency) {}

    /**
     * الربح = المبيعات (سعر الطلبات) − المرتجعات − المصاريف − الرواتب.
     * الدفعات والديون السابقة ما بتدخل بالربح، لأن سعر الطلب محسوب من يوم الطلب.
     */
    public function report(Period $period): array
    {
        $orders = $period->apply(CustomerOrder::where('currency', $this->currency)->whereNotNull('amount'), 'ordered_on')->get();
        $entries = $period->apply(AccountEntry::where('currency', $this->currency), 'entry_date')->get();
        $byType = fn (string $type) => $entries->where('type', $type);

        $months = $orders->map(fn ($o) => $o->ordered_on)->concat($entries->whereIn('type', ['refund', 'expense', 'payroll'])->map(fn ($e) => $e->entry_date))
            ->map(fn ($date) => $date->format('Y-m'))->unique()->sort()->values();

        // الصندوق حسب العملة اللي انقبضت فعلاً، مش عملة الدين
        $foreign = $period->apply(AccountEntry::whereIn('type', ['payment', 'refund'])->where('received_currency', $this->currency), 'entry_date')->get();
        $foreignSum = fn (string $type) => round((float) $foreign->where('type', $type)->sum(fn ($e) => (float) $e->received_amount), 2);
        $collectedForeign = $foreignSum('payment');
        $refundedForeign = $foreignSum('refund');
        $cashRefunds = $this->sum($byType('refund')->where('reduces_debt', false)->whereNull('received_currency')) + $refundedForeign;
        $total = $this->profit($orders, $entries);
        $collected = round($this->sum($byType('payment')->whereNull('received_currency')) + $collectedForeign, 2);
        $paidOut = round($cashRefunds + $total['expenses'] + $total['payroll'] + $this->sum($byType('partner')), 2);

        return [
            ...$total,
            'partnerShare' => $this->partnerShare($period),
            'orders' => $orders->count(),
            'months' => $months->mapWithKeys(fn ($month) => [$month => $this->profit(
                $orders->filter(fn ($o) => $o->ordered_on->format('Y-m') === $month),
                $entries->filter(fn ($e) => $e->entry_date->format('Y-m') === $month),
            )]),
            'expenseGroups' => $this->groups($byType('expense')),
            'payrollGroups' => $this->groups($byType('payroll')),
            'collected' => $collected,
            'refundedForeign' => $refundedForeign,
            'collectedForeign' => $collectedForeign,
            'paidOut' => $paidOut,
            'cash' => round($collected - $paidOut, 2),
            'receivable' => round($this->balances($period->to)->sum('balance'), 2),
        ];
    }

    /**
     * حصة الشريك: كل مبلغ على النسبة اللي كانت ماشية بتاريخه. مش مصروف، فما بتنقّص الربح نفسه.
     * الخسارة كمان إله منها نسبته، فبتنخصم من حصصه.
     */
    public function partnerShare(Period $period): float
    {
        $shares = PartnerShare::orderByDesc('starts_on')->get()->map(fn ($s) => [$s->starts_on->format('Y-m-d'), (float) $s->percent]);
        if ($shares->isEmpty()) {
            return 0;
        }
        $part = fn ($date, $amount) => (float) $amount * ($shares->first(fn ($s) => $s[0] <= $date->format('Y-m-d'))[1] ?? 0) / 100;
        $sales = $period->apply(CustomerOrder::where('currency', $this->currency)->whereNotNull('amount'), 'ordered_on')->get()
            ->sum(fn ($o) => $part($o->ordered_on, $o->amount));
        $costs = $period->apply(AccountEntry::where('currency', $this->currency)->whereIn('type', ['refund', 'expense', 'payroll']), 'entry_date')->get()
            ->sum(fn ($e) => $part($e->entry_date, $e->amount));

        return round($sales - $costs, $this->currency === 'usd' ? 2 : 0);
    }

    /** كل اللي إله من أول الشراكة، ناقص اللي أخده. */
    public function partnerBalance(string $until): array
    {
        $earned = $this->partnerShare(new Period('2000-01-01', $until));
        $paid = $this->sum(AccountEntry::where(['currency' => $this->currency, 'type' => 'partner'])->whereDate('entry_date', '<=', $until)->get());

        return ['earned' => $earned, 'paid' => $paid, 'balance' => round($earned - $paid, 2)];
    }

    /** الدين على كل زبون: + طلبات وديون سابقة، − دفعات ومرتجعات مخصومة من الدين. */
    public function balances(?string $until = null, ?Customer $customer = null): Collection
    {
        $plus = $minus = [];
        foreach ($this->movements($until, $customer) as $row) {
            $id = $row['customer_id'];
            $plus[$id] = ($plus[$id] ?? 0) + max($row['change'], 0);
            $minus[$id] = ($minus[$id] ?? 0) - min($row['change'], 0);
        }

        return collect($plus)->map(fn ($amount, $id) => [
            'plus' => round($amount, 2),
            'minus' => round($minus[$id], 2),
            'balance' => round($amount - $minus[$id], 2),
        ]);
    }

    /** كشف حساب زبون: كل حركة والرصيد بعدها، الأقدم أولاً. */
    public function statement(Customer $customer): Collection
    {
        $balance = 0;

        return $this->movements(null, $customer)
            ->sort(fn ($a, $b) => [$a['date'], $a['change'] < 0] <=> [$b['date'], $b['change'] < 0])->values()
            ->map(function ($row) use (&$balance) {
                $balance = round($balance + $row['change'], 2);

                return [...$row, 'balance' => $balance];
            });
    }

    private function movements(?string $until, ?Customer $customer): Collection
    {
        $scope = fn ($query, $column) => $query->where('currency', $this->currency)
            ->when($until, fn ($q) => $q->whereDate($column, '<=', $until))
            ->when($customer, fn ($q) => $q->where('customer_id', $customer->id))->orderBy('id')->get();

        $orders = $scope(CustomerOrder::whereNotNull('amount'), 'ordered_on')->toBase()->map(fn ($order) => [
            'customer_id' => $order->customer_id, 'date' => $order->ordered_on->format('Y-m-d'),
            'label' => 'طلب', 'note' => $order->details, 'change' => (float) $order->amount,
        ]);
        $entries = $scope(AccountEntry::whereNotNull('customer_id')->where(fn ($q) => $q
            ->whereIn('type', ['payment', 'charge'])
            ->orWhere(fn ($q) => $q->where('type', 'refund')->where('reduces_debt', true))), 'entry_date')
            ->toBase()->map(fn ($entry) => [
                'customer_id' => $entry->customer_id, 'date' => $entry->entry_date->format('Y-m-d'),
                'label' => $entry->label(), 'note' => implode(' - ', array_filter([$entry->receivedText(), $entry->note])),
                'change' => (float) $entry->amount * ($entry->type === 'charge' ? 1 : -1),
            ]);

        return $orders->concat($entries);
    }

    private function profit(Collection $orders, Collection $entries): array
    {
        $sales = $this->sum($orders);
        $refunds = $this->sum($entries->where('type', 'refund'));
        $expenses = $this->sum($entries->where('type', 'expense'));
        $payroll = $this->sum($entries->where('type', 'payroll'));

        return compact('sales', 'refunds', 'expenses', 'payroll') + ['profit' => round($sales - $refunds - $expenses - $payroll, 2)];
    }

    private function groups(Collection $entries): Collection
    {
        return $entries->groupBy('title')->map(fn ($group) => $this->sum($group))->sortDesc();
    }

    private function sum(Collection $rows): float
    {
        return round((float) $rows->sum(fn ($row) => (float) $row->amount), 2);
    }
}
