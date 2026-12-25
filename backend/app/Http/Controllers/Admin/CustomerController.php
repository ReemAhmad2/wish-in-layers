<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Images;
use Closure;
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
            'details' => ['nullable', 'string', 'max:2000'],
            'ordered_on' => ['nullable', 'required_with:details', 'date_format:Y-m-d'],
        ]);
        $customer = new Customer;
        DB::transaction(function () use ($request, $customer, $data) {
            $this->save($request, $customer, $data);
            if (filled($data['details'] ?? null)) {
                $customer->orders()->create(['details' => $data['details'], 'ordered_on' => $data['ordered_on']]);
            }
        });

        return redirect()->route('admin.customers.edit', $customer)->with('ok', 'تمت إضافة «'.$customer->name.'».');
    }

    /** صفحة الزبون: معلوماته، وكل طلباته. */
    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', ['customer' => $customer->load('orders')]);
    }

    public function update(Request $request, Customer $customer)
    {
        $this->save($request, $customer, $request->validate($this->rules($customer)));

        return redirect()->route('admin.customers.edit', $customer)->with('ok', 'تم حفظ «'.$customer->name.'».');
    }

    public function destroy(Customer $customer)
    {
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
            'phone' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, Closure $fail) use ($customer) {
                $key = Customer::phoneKey($value);
                if (strlen((string) $key) < 6) {
                    return $fail('تحقق من رقم الهاتف، الصيغة غير صحيحة.');
                }
                $other = Customer::where('phone_key', $key)->whereKeyNot($customer->id ?? 0)->first();
                if ($other) {
                    $fail('هذا الرقم مسجّل مسبقاً باسم «'.$other->name.'». ابحث عنه في الزبائن وأضف الطلب إلى صفحته.');
                }
            }],
            'image' => Images::RULES,
        ];
    }
}
