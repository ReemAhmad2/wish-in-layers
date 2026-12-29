<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountEntry;
use App\Models\PartnerShare;
use App\Support\Accounts;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index(Request $request, Accounts $accounts)
    {
        $period = Period::fromRequest($request);

        $entries = $period->apply(AccountEntry::with(['customer', 'order'])->where('type', 'partner'), 'entry_date')
            ->orderByDesc('entry_date')->orderByDesc('id')->get();

        return view('admin.accounts.partner', [
            'period' => $period,
            'shares' => PartnerShare::orderByDesc('starts_on')->get(),
            'profit' => $accounts->report($period)['profit'],
            'share' => $accounts->partnerShare($period),
            'balance' => $accounts->partnerBalance($period->to),
            'entries' => $entries, 'total' => $accounts->sum($entries),
        ]);
    }

    public function store(Request $request)
    {
        $percent = $request->input('percent');
        $request->merge(['percent' => is_string($percent) ? trim(strtr(Money::digits($percent), ['%' => '', '٪' => '', '٫' => '.'])) : $percent]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'percent' => ['bail', 'required', 'regex:/^\d{1,3}(\.\d{1,2})?$/', 'numeric', 'between:0,100'],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01'],
        ]);
        // نفس التاريخ: منعدّل النسبة بدل ما نضيف سطر تاني
        $share = PartnerShare::whereDate('starts_on', $data['starts_on'])->first() ?? new PartnerShare;
        $share->fill($data)->save();

        return back()->with('ok', 'تم حفظ نسبة الشريك: '.$share->percentText().' من تاريخ '.$share->starts_on->format('d/m/Y').'.');
    }

    public function destroy(PartnerShare $share)
    {
        $share->delete();

        return back()->with('ok', 'تم حذف النسبة.');
    }
}
