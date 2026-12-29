<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Support\Rate;
use Illuminate\Http\Request;

class RateController extends Controller
{
    public function edit()
    {
        return view('admin.accounts.rate', ['rate' => Rate::current()]);
    }

    public function update(Request $request)
    {
        $request->merge(['rate' => Money::parse($request->input('rate'))]);
        Rate::set((int) $request->validate(['rate' => ['required', ...Rate::RULES]])['rate']);

        return back()->with('ok', 'تم حفظ سعر الصرف: '.number_format(Rate::current()).' ل.ل للدولار.');
    }
}
