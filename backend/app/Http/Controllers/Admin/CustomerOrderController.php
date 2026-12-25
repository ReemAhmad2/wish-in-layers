<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Support\Images;
use Illuminate\Http\Request;

class CustomerOrderController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        return $this->save($request, $customer->orders()->make(), 'تمت إضافة الطلب.');
    }

    public function update(Request $request, CustomerOrder $order)
    {
        return $this->save($request, $order, 'تم حفظ الطلب.');
    }

    public function destroy(CustomerOrder $order)
    {
        $order->delete();

        return redirect()->route('admin.customers.edit', $order->customer_id)->with('ok', 'تم حذف الطلب.');
    }

    public function photo(CustomerOrder $order)
    {
        return $order->imageResponse();
    }

    private function save(Request $request, CustomerOrder $order, string $message)
    {
        $data = $request->validate([
            'details' => ['required', 'string', 'max:2000'],
            'ordered_on' => ['required', 'date_format:Y-m-d'],
            'image' => Images::RULES,
        ]);
        $order->fill(['details' => $data['details'], 'ordered_on' => $data['ordered_on']]);
        $order->takeImage($request);
        $order->save();

        return redirect()->route('admin.customers.edit', $order->customer_id)->with('ok', $message);
    }
}
