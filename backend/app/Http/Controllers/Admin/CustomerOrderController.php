<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Support\Images;
use App\Support\Money;
use App\Support\OrderInput;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerOrderController extends Controller
{
    /** كل الطلبات، من كل الزبائن. */
    public function index(Request $request)
    {
        $q = trim((string) $request->string('q'));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $show = (string) $request->string('show');
        [$from, $to] = [Period::date($request->input('from')), Period::date($request->input('to'))];

        $query = CustomerOrder::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->whereLike('details', $like)
                ->orWhereHas('customer', fn ($c) => $c->whereLike('name', $like))))
            ->when($from, fn ($query) => $query->whereDate('ordered_on', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('ordered_on', '<=', $to))
            ->when($show === 'unpriced', fn ($query) => $query->whereNull('amount'))
            ->when(isset(Money::CURRENCIES[$show]), fn ($query) => $query->where('currency', $show));

        return view('admin.orders.index', [
            'q' => $q, 'show' => $show, 'from' => $from, 'to' => $to,
            'count' => (clone $query)->count(),
            // نفس المجموع بالعملتين، كل طلب على سعر صرفه
            'total' => (array) (clone $query)->whereNotNull('amount')->toBase()->selectRaw(
                "coalesce(sum(case when currency = 'usd' then amount else amount * 1.0 / rate end), 0) as usd,
                coalesce(sum(case when currency = 'lbp' then amount else amount * rate end), 0) as lbp")->first(),
            'orders' => $query->with(['customer', 'entries'])->orderByDesc('ordered_on')->orderByDesc('id')
                ->simplePaginate(50)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('admin.orders.create', ['customers' => Customer::orderBy('name')->get()]);
    }

    /** طلب من صفحة الطلبات: لزبون موجود أو جديد. */
    public function add(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            ...($request->filled('customer_id') ? [] : [
                'name' => ['required', 'string', 'max:100'],
                'phone' => ['nullable', 'string', 'max:30', Customer::phoneRule()],
            ]),
            ...OrderInput::rules($request), 'image' => Images::RULES,
        ]);
        DB::transaction(function () use ($request, $data) {
            $customer = filled($data['customer_id'] ?? null)
                ? Customer::findOrFail($data['customer_id'])
                : Customer::create(['name' => $data['name'], 'phone' => $data['phone'] ?? null]);
            $this->save($request, $customer->orders()->make(), $data);
        });

        return redirect()->route('admin.orders.index')->with('ok', 'تمت إضافة الطلب.');
    }

    public function store(Request $request, Customer $customer)
    {
        $data = $request->validate([...OrderInput::rules($request), 'image' => Images::RULES]);
        DB::transaction(fn () => $this->save($request, $customer->orders()->make(), $data));

        return redirect()->route('admin.customers.edit', $customer)->with('ok', 'تمت إضافة الطلب.');
    }

    public function update(Request $request, CustomerOrder $order)
    {
        $data = $request->validate([...OrderInput::rules($request), 'image' => Images::RULES]);
        $currency = filled($data['amount'] ?? null) ? $data['currency'] : null;
        if ($currency !== $order->currency && $order->entries()->exists()) {
            throw ValidationException::withMessages(['currency' => 'لا يمكن تغيير عملة الطلب أو حذف سعره لأن عليه دفعات أو مرتجعات. احذفها أولاً من الحسابات.']);
        }
        if ($currency && filled($data['rate'] ?? null) && (int) $data['rate'] !== (int) $order->rate && $order->entries()->whereColumn('received_currency', '!=', 'currency')->exists()) {
            throw ValidationException::withMessages(['rate' => 'لا يمكن تغيير سعر الصرف لأن على الطلب دفعات بالعملة الأخرى محسوبة عليه. احذفها أولاً من الحسابات.']);
        }
        $this->save($request, $order, $data, pay: false);

        return back(fallback: route('admin.customers.edit', $order->customer_id))->with('ok', 'تم حفظ الطلب.');
    }

    public function destroy(CustomerOrder $order)
    {
        $back = back(fallback: route('admin.customers.edit', $order->customer_id));
        if ($order->entries()->exists()) {
            return $back->with('bad', 'لا يمكن حذف هذا الطلب لأن عليه دفعات أو مرتجعات. احذفها أولاً من الحسابات.');
        }
        $order->delete();

        return $back->with('ok', 'تم حذف الطلب.');
    }

    public function photo(CustomerOrder $order)
    {
        return $order->imageResponse();
    }

    private function save(Request $request, CustomerOrder $order, array $data, bool $pay = true): void
    {
        OrderInput::fill($order, $data);
        $lines = $pay ? OrderInput::payment($order, $data) : [];
        $order->takeImage($request);
        $order->save();
        $order->record($lines, $data['paid_on'] ?? null);
    }
}
