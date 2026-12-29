<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountEntry;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PartnerShare;
use App\Models\TeamMember;
use App\Support\Accounts;
use App\Support\MixedPayment;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function report(Request $request, string $currency)
    {
        $period = Period::fromRequest($request);

        return view('admin.accounts.report', [
            'currency' => $currency, 'period' => $period, 'report' => (new Accounts($currency))->report($period),
            'hasPartner' => PartnerShare::exists(),
            'unpriced' => $period->apply(CustomerOrder::whereNull('amount'), 'ordered_on')->count(),
        ]);
    }

    public function receivables(Request $request, string $currency)
    {
        $accounts = new Accounts($currency);
        $customer = Customer::find($request->integer('customer'));
        $period = Period::fromRequest($request);
        $balances = $accounts->balances(null, $customer);

        return view('admin.accounts.receivables', [
            'currency' => $currency, 'period' => $period, 'customer' => $customer, 'rate' => MixedPayment::lastRate(),
            'balances' => $balances->where('balance', '!=', 0)->sortByDesc('balance'),
            'totals' => ['plus' => $balances->sum('plus'), 'minus' => $balances->sum('minus'), 'balance' => $balances->sum('balance')],
            'statement' => $customer ? $accounts->statement($customer) : null,
            'customers' => Customer::orderBy('name')->get()->keyBy('id'),
            'entries' => $this->entries($currency, ['payment', 'charge'], $period)
                ->when($customer, fn ($q) => $q->where('customer_id', $customer->id))->get(),
        ]);
    }

    public function entriesPage(Request $request, string $currency, string $type)
    {
        $period = Period::fromRequest($request);
        $names = AccountEntry::where('type', $type)->whereNotNull('title')->distinct()->pluck('title');
        $defaults = match ($type) {
            'expense' => ['مواد أولية', 'تغليف', 'إيجار', 'كهرباء ومولّد', 'توصيل', 'إعلانات', 'صيانة'],
            'payroll' => TeamMember::ordered()->get()->map(fn ($member) => $member->name['ar'] ?? null)->filter()->all(),
            default => [],
        };

        return view('admin.accounts.entries', [
            'currency' => $currency, 'type' => $type, 'period' => $period,
            'entries' => $this->entries($currency, [$type], $period)->get(), 'rate' => MixedPayment::lastRate(),
            'names' => $names->concat($defaults)->unique()->values(),
            'customers' => $type === 'refund' ? Customer::orderBy('name')->get()->keyBy('id') : collect(),
        ]);
    }

    public function store(Request $request, string $currency)
    {
        $type = $request->validate(['type' => ['required', Rule::in(array_keys(AccountEntry::TYPES))]])['type'];

        $entry = new AccountEntry(['type' => $type, 'currency' => $currency]);
        if ($type === 'partner') {
            $partner = PartnerShare::whereDate('starts_on', '<=', today())->orderByDesc('starts_on')->first() ?? PartnerShare::orderBy('starts_on')->first();
            if (! $partner) {
                return back()->with('bad', 'حدّد نسبة الشريك أولاً.');
            }
            $entry->title = $partner->name;
        }
        if ($type !== 'payment' && ($type !== 'refund' || $request->boolean('reduces_debt'))) {
            return $this->save($request, $entry);
        }

        $data = $this->validatedMixed($request, $currency, ['customer_id' => [$type === 'payment' ? 'required' : 'nullable', 'integer', 'exists:customers,id']]);
        $this->recordMixed($data, ['type' => $type, 'currency' => $currency, 'customer_id' => $data['customer_id'] ?? null]);
        $entry->fill(['entry_date' => $data['entry_date']]);

        return $this->backTo($request, $entry, 'تم الحفظ بتاريخ '.$entry->entry_date->format('d/m/Y').'.');
    }

    public function update(Request $request, AccountEntry $entry)
    {
        return $this->save($request, $entry);
    }

    public function destroy(Request $request, AccountEntry $entry)
    {
        $entry->delete();

        return $this->backTo($request, $entry, 'تم الحذف.');
    }

    /** دفعة أو مرتجع على طلب محدد: العملة والزبون من الطلب نفسه. */
    public function storeForOrder(Request $request, CustomerOrder $order)
    {
        if ($order->amount === null) {
            return back()->with('bad', 'حدّد سعر الطلب أولاً، ثم سجّل الدفعة.');
        }
        $kind = $request->validate(['kind' => ['required', 'in:payment,refund_cash,refund_debt']])['kind'];
        $type = $kind === 'payment' ? 'payment' : 'refund';
        // المخصوم من الدين ما فيه نقود، فهو دايماً بعملة الطلب
        $data = $kind === 'refund_debt' ? $this->validated($request, $order->currency) : $this->validatedMixed($request, $order->currency);
        $this->recordMixed($data, [
            'type' => $type, 'reduces_debt' => $kind === 'refund_debt',
            'currency' => $order->currency, 'customer_id' => $order->customer_id, 'customer_order_id' => $order->id,
        ]);

        return back()->with('ok', $type === 'payment' ? 'تم تسجيل الدفعة.' : 'تم تسجيل المرتجع.');
    }

    /** دفعة أو مرتجع نقدي بعملة الحساب، أو بالعملة التانية، أو بالتنين سوا. */
    private function validatedMixed(Request $request, string $currency, array $rules = []): array
    {
        $request->merge(array_map(Money::parse(...), $request->only(['other_amount', 'rate'])));

        return $this->validated($request, $currency, [
            'amount' => ['nullable', 'required_without:other_amount', ...Money::rules($currency)],
            ...MixedPayment::rules($currency), ...$rules,
        ]);
    }

    private function recordMixed(array $data, array $base): void
    {
        DB::transaction(fn () => MixedPayment::record(
            [...$base, 'entry_date' => $data['entry_date'], 'note' => $data['note'] ?? null],
            $data['amount'] ?? null, $data['other_amount'] ?? null, $data['rate'] ?? null,
        ));
    }

    private function save(Request $request, AccountEntry $entry)
    {
        $named = in_array($entry->type, ['expense', 'payroll']);
        // سطر مربوط بطلب: زبونه هو زبون الطلب
        $picksCustomer = ! $named && $entry->type !== 'partner' && ! $entry->customer_order_id;
        $needsCustomer = $entry->type !== 'refund' || ($request->boolean('reduces_debt') && $entry->received_currency === null);

        // دفعة أو مرتجع بغير عملة الحساب: منعدّل المبلغ الفعلي وسعر الصرف، والباقي بينحسب
        $foreign = $entry->received_currency !== null;
        if ($foreign) {
            $request->merge(['rate' => Money::parse($request->input('rate'))]);
        }
        $data = $this->validated($request, $foreign ? $entry->received_currency : $entry->currency, [
            ...($foreign ? ['rate' => ['required', ...array_slice(MixedPayment::rules($entry->currency)['rate'], 2)]] : []),
            ...($named ? ['title' => ['required', 'string', 'max:100']] : []),
            ...($picksCustomer ? ['customer_id' => [$needsCustomer ? 'required' : 'nullable', 'integer', 'exists:customers,id']] : []),
        ]);
        $entry->fill(['amount' => $data['amount'], 'entry_date' => $data['entry_date'], 'note' => $data['note'] ?? null]);
        if ($foreign) {
            $entry->fill(MixedPayment::attributes($data['amount'], $entry->currency, $data['rate'], 'amount'));
        }
        if ($named) {
            $entry->title = trim($data['title']);
        }
        if ($picksCustomer) {
            $entry->customer_id = $data['customer_id'] ?? null;
        }
        if ($entry->type === 'refund' && ! $foreign) {
            $entry->reduces_debt = $request->boolean('reduces_debt');
        }
        $entry->save();

        return $this->backTo($request, $entry, 'تم الحفظ بتاريخ '.$entry->entry_date->format('d/m/Y').'.');
    }

    private function validated(Request $request, string $currency, array $rules = []): array
    {
        $request->merge(['amount' => Money::parse($request->input('amount'))]);

        return $request->validate([
            'amount' => ['required', ...Money::rules($currency)],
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
        $query = ['currency' => $entry->currency, ...$period->query()];
        $url = match ($entry->type) {
            'payment', 'charge' => route('admin.accounts.receivables', $query + ($request->filled('customer') ? ['customer' => $request->integer('customer')] : [])),
            'partner' => route('admin.accounts.partner', $query),
            default => route('admin.accounts.entries', $query + ['type' => $entry->type]),
        };

        return redirect($url)->with('ok', $message);
    }

    private function entries(string $currency, array $types, Period $period)
    {
        return $period->apply(AccountEntry::with(['customer', 'order'])->where('currency', $currency)->whereIn('type', $types), 'entry_date')
            ->orderByDesc('entry_date')->orderByDesc('id');
    }
}
