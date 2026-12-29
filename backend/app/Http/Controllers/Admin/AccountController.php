<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountEntry;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PartnerShare;
use App\Models\TeamMember;
use App\Support\Accounts;
use App\Support\Money;
use App\Support\Period;
use App\Support\Rate;
use App\Support\Till;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function report(Request $request, Accounts $accounts)
    {
        $period = Period::fromRequest($request);

        return view('admin.accounts.report', [
            'period' => $period, 'report' => $accounts->report($period),
            'hasPartner' => PartnerShare::exists(),
            'unpriced' => $period->apply(CustomerOrder::whereNull('amount'), 'ordered_on')->count(),
        ]);
    }

    public function receivables(Request $request, Accounts $accounts)
    {
        $customer = Customer::find($request->integer('customer'));
        $period = Period::fromRequest($request);
        $balances = $accounts->balances(null, $customer);

        return view('admin.accounts.receivables', [
            'period' => $period, 'customer' => $customer, 'rate' => Rate::current(),
            'balances' => $balances->filter(fn ($left) => $left['usd'] != 0 || $left['lbp'] != 0)
                ->map(fn ($left) => ['left' => $left, 'total' => $accounts->total([$left])])->sortByDesc('total.usd'),
            'total' => $accounts->total($balances),
            'statement' => $customer ? $accounts->statement($customer) : null,
            'customers' => Customer::orderBy('name')->get()->keyBy('id'),
            'entries' => $this->entries(['payment', 'change', 'charge'], $period)
                ->when($customer, fn ($q) => $q->where('customer_id', $customer->id))->get(),
        ]);
    }

    public function entriesPage(Request $request, Accounts $accounts, string $type)
    {
        $period = Period::fromRequest($request);
        $names = AccountEntry::where('type', $type)->whereNotNull('title')->distinct()->pluck('title');
        $defaults = match ($type) {
            'expense' => ['مواد أولية', 'تغليف', 'إيجار', 'كهرباء ومولّد', 'توصيل', 'إعلانات', 'صيانة'],
            'payroll' => TeamMember::ordered()->get()->map(fn ($member) => $member->name['ar'] ?? null)->filter()->all(),
            default => [],
        };
        $entries = $this->entries([$type], $period)->get();

        return view('admin.accounts.entries', [
            'type' => $type, 'period' => $period, 'entries' => $entries, 'total' => $accounts->sum($entries),
            'names' => $names->concat($defaults)->unique()->values(),
            'customers' => $type === 'refund' ? Customer::orderBy('name')->get()->keyBy('id') : collect(),
        ]);
    }

    /** سطر جديد: المبلغ بالدولار أو بالليرة أو بالتنين، وكل عملة بتنحفظ بسطر. */
    public function store(Request $request, Accounts $accounts)
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_diff(array_keys(AccountEntry::TYPES), ['change']))]])['type'];
        $base = ['type' => $type, 'reduces_debt' => $type === 'refund' && $request->boolean('reduces_debt')];
        if ($type === 'partner') {
            $partner = PartnerShare::whereDate('starts_on', '<=', today())->orderByDesc('starts_on')->first() ?? PartnerShare::orderBy('starts_on')->first();
            if (! $partner) {
                return back()->with('bad', 'حدّد نسبة الشريك أولاً.');
            }
            $base['title'] = $partner->name;
        }
        $data = $this->validated($request, [...Till::rules(), ...$this->ownerRules($type, $base['reduces_debt'])]);
        $base += ['entry_date' => $data['entry_date'], 'note' => $data['note'] ?? null, 'customer_id' => $data['customer_id'] ?? null, 'title' => isset($data['title']) ? trim($data['title']) : null];

        $lines = $type === 'payment' || $base['reduces_debt']
            ? Till::allocate($accounts->balances(null, Customer::find($data['customer_id']))->first() ?? ['usd' => 0, 'lbp' => 0], Rate::current(), $data)
            : $this->perCurrency($data);
        if ($base['reduces_debt']) {
            // ما في نقود رجعت، بس الدين نقص
            $lines = array_map(fn ($line) => ['received_amount' => null, 'received_currency' => null] + $line, $lines);
        }
        DB::transaction(fn () => array_walk($lines, fn ($line) => AccountEntry::create([...$base, ...$line])));

        return $this->backTo($request, new AccountEntry($base), 'تم الحفظ بتاريخ '.date('d/m/Y', strtotime($data['entry_date'])).'.');
    }

    public function update(Request $request, AccountEntry $entry)
    {
        // المبلغ الفعلي بعملته. إذا الدين بعملة تانية، بيتحوّل على سعر السطر
        $unit = $entry->received_currency ?? $entry->currency;
        $request->merge(array_map(Money::parse(...), $request->only(['amount', 'rate'])));
        $owner = $entry->customer_order_id ? [] : $this->ownerRules($entry->type, $entry->type === 'refund' && $request->boolean('reduces_debt'));
        $data = $this->validated($request, [
            'amount' => ['required', ...($entry->type === 'change' ? [...Till::backRules()['back_'.$unit], 'gt:0'] : Money::rules($unit))], 'rate' => ['nullable', ...Rate::RULES], ...$owner,
        ]);
        $rate = (int) ($entry->customer_order_id ? $entry->rate : ($data['rate'] ?? $entry->rate));
        if ((float) $data['amount'] !== (float) ($entry->received_amount ?? $entry->amount) || $rate !== (int) $entry->rate) {
            $entry->fill(Till::line($entry->currency, $unit, (float) $data['amount'], $rate));
        }
        $entry->fill(['entry_date' => $data['entry_date'], 'note' => $data['note'] ?? null]);
        if (isset($owner['title'])) {
            $entry->title = trim($data['title']);
        }
        if (isset($owner['customer_id'])) {
            $entry->customer_id = $data['customer_id'] ?? null;
        }
        if ($entry->type === 'refund' && $entry->received_currency === null) {
            $entry->reduces_debt = $request->boolean('reduces_debt');
        }
        $entry->save();

        return $this->backTo($request, $entry, 'تم الحفظ بتاريخ '.$entry->entry_date->format('d/m/Y').'.');
    }

    public function destroy(Request $request, AccountEntry $entry)
    {
        $entry->delete();

        return $this->backTo($request, $entry, 'تم الحذف.');
    }

    /** دفعة أو مرتجع على طلب محدد: العملة والزبون وسعر الصرف من الطلب نفسه. */
    public function storeForOrder(Request $request, CustomerOrder $order)
    {
        if ($order->amount === null) {
            return back()->with('bad', 'حدّد سعر الطلب أولاً، ثم سجّل الدفعة.');
        }
        $kind = $request->validate(['kind' => ['required', 'in:payment,refund_cash,refund_debt']])['kind'];
        $data = $this->validated($request, [...Till::rules(), ...($kind === 'payment' ? Till::backRules() : [])]);
        if ($kind === 'payment') {
            $lines = Till::settle($order->currency, $order->rate, $order->dueBoth(), $data);
        } else {
            $lines = array_map(fn ($line) => ['type' => 'refund', 'reduces_debt' => $kind === 'refund_debt'] + $line, $this->perCurrency($data, $order));
            if ($kind === 'refund_debt') {
                $lines = [['received_amount' => null, 'received_currency' => null, 'amount' => array_sum(array_column($lines, 'amount'))] + $lines[0]];
            }
        }
        if (! $lines) {
            return back()->with('bad', 'لم يُسجّل شيء: الباقي المُعاد يساوي المبلغ المدفوع.');
        }
        DB::transaction(fn () => $order->record($lines, $data['entry_date'], $data['note'] ?? null));

        return back()->with('ok', $kind === 'payment' ? 'تم تسجيل الدفعة.' : 'تم تسجيل المرتجع.');
    }

    /** سطر لكل عملة انكتبت. مع طلب: محسوبين بعملته وعلى سعره. */
    private function perCurrency(array $data, ?CustomerOrder $order = null): array
    {
        $lines = [];
        foreach (array_keys(Money::CURRENCIES) as $unit) {
            if (filled($data['paid_'.$unit] ?? null)) {
                $currency = $order?->currency ?? $unit;
                $lines[] = ['currency' => $currency, ...Till::line($currency, $unit, (float) $data['paid_'.$unit], $order?->rate ?? Rate::current())];
            }
        }

        return $lines;
    }

    private function ownerRules(string $type, bool $reducesDebt): array
    {
        return match ($type) {
            'expense', 'payroll' => ['title' => ['required', 'string', 'max:100']],
            'partner' => [],
            default => ['customer_id' => [$type !== 'refund' || $reducesDebt ? 'required' : 'nullable', 'integer', 'exists:customers,id']],
        };
    }

    private function validated(Request $request, array $rules): array
    {
        $request->merge(array_map(Money::parse(...), $request->only(Till::FIELDS)));

        return $request->validate([
            'entry_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
            'note' => ['nullable', 'string', 'max:500'],
            ...$rules,
        ]);
    }

    /** منرجع على نفس الفترة، إلا إذا تاريخ السطر براتها: منفتح شهره حتى يبيّن. */
    private function backTo(Request $request, AccountEntry $entry, string $message)
    {
        $period = Period::fromRequest($request);
        if (! $period->contains($entry->entry_date->format('Y-m-d'))) {
            $period = Period::month($entry->entry_date);
        }
        $query = $period->query();
        $url = match ($entry->type) {
            'payment', 'change', 'charge' => route('admin.accounts.receivables', $query + ($request->filled('customer') ? ['customer' => $request->integer('customer')] : [])),
            'partner' => route('admin.accounts.partner', $query),
            default => route('admin.accounts.entries', $query + ['type' => $entry->type]),
        };

        return redirect($url)->with('ok', $message);
    }

    private function entries(array $types, Period $period)
    {
        return $period->apply(AccountEntry::with(['customer', 'order'])->whereIn('type', $types), 'entry_date')
            ->orderByDesc('entry_date')->orderByDesc('id');
    }
}
