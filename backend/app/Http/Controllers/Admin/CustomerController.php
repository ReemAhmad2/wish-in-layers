<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Accounts;
use App\Support\Images;
use App\Support\OrderInput;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->string('q'));
        $key = preg_match('/\pL/u', $q) ? null : Customer::phoneKey($q);
        $like = fn (string $text) => '%'.addcslashes($text, '%_\\').'%';

        return view('admin.customers.index', [
            'q' => $q,
            'customers' => Customer::withCount('orders')->withMax('orders', 'ordered_on')
                ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                    ->whereLike('name', $like($q))
                    ->when($key, fn ($w) => $w->orWhereLike('phone_key', $like($key)))))
                ->orderByDesc('orders_max_ordered_on')->orderByDesc('id')
                ->simplePaginate(50)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.customers.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            ...$this->rules(new Customer),
            ...OrderInput::rules($request, optional: true),
        ]);
        $customer = new Customer;
        $order = filled($data['details'] ?? null) ? OrderInput::fill($customer->orders()->make(), $data) : null;
        $lines = $order ? OrderInput::payment($order, $data) : [];
        DB::transaction(function () use ($request, $customer, $data, $order, $lines) {
            $this->save($request, $customer, $data);
            if ($order) {
                $customer->orders()->save($order);
                $order->record($lines, $data['paid_on'] ?? null);
            }
        });

        return redirect()->route('admin.customers.edit', $customer)->with('ok', 'تمت إضافة «'.$customer->name.'».');
    }

    /** صفحة الزبون: معلوماته، وكل طلباته. */
    public function edit(Customer $customer, Accounts $accounts)
    {
        $left = $accounts->balances(null, $customer)->first();

        return view('admin.customers.edit', [
            'customer' => $customer->load('orders.entries'),
            'left' => $left, 'total' => $left ? $accounts->total([$left]) : null,
        ]);
    }

    public function update(Request $request, Customer $customer)
    {
        $this->save($request, $customer, $request->validate($this->rules($customer)));

        return redirect()->route('admin.customers.edit', $customer)->with('ok', 'تم حفظ «'.$customer->name.'».');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->hasAccounts()) {
            return back(fallback: route('admin.customers.edit', $customer))
                ->with('bad', 'لا يمكن حذف «'.$customer->name.'» لأن له طلبات بأسعار أو حركات في الحسابات، وحذفه يغيّر أرباح الفترات السابقة.');
        }
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('ok', 'تم حذف «'.$customer->name.'» مع طلباته.');
    }

    public function photo(Customer $customer)
    {
        return $customer->imageResponse();
    }

    private function save(Request $request, Customer $customer, array $data): void
    {
        $customer->fill(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
        $customer->takeImage($request);
        $customer->save();
    }

    private function rules(Customer $customer): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', Customer::phoneRule($customer->id)],
            'image' => Images::RULES,
        ];
    }
}
