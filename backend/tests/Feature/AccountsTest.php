<?php

namespace Tests\Feature;

use App\Models\AccountEntry;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PartnerShare;
use App\Models\User;
use App\Support\Accounts;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 12:00');
        $this->actingAs(User::factory()->create());
    }

    private function entry(string $currency, array $data): void
    {
        $this->post("/admin/accounts/$currency", $data)->assertSessionHasNoErrors()->assertRedirect();
    }

    private function report(string $currency, string $from, string $to): array
    {
        return (new Accounts($currency))->report(new Period($from, $to));
    }

    public function test_needs_login(): void
    {
        auth()->logout();
        foreach (['orders', 'accounts/usd', 'accounts/lbp/receivables', 'accounts/usd/payroll'] as $page) {
            $this->get("/admin/$page")->assertRedirect('/admin/login');
        }
        $this->post('/admin/accounts/usd', ['type' => 'expense'])->assertRedirect('/admin/login');
    }

    public function test_profit_uses_the_entered_date_and_keeps_currencies_apart(): void
    {
        $order = ['name' => 'سارة', 'details' => 'كيك', 'ordered_on' => '2026-11-30', 'amount' => '100.50', 'currency' => 'usd', 'paid_usd' => '40', 'paid_on' => '2026-12-01'];
        $this->post('/admin/orders', $order)->assertSessionHasNoErrors();
        $sara = Customer::sole();
        $this->post('/admin/orders', ['customer_id' => $sara->id, 'details' => 'كوكيز', 'ordered_on' => '2026-11-10', 'amount' => '٩٬٠٠٠٬٠٠٠', 'currency' => 'lbp'])->assertSessionHasNoErrors();
        $this->entry('usd', ['type' => 'expense', 'title' => 'إيجار', 'amount' => '20.25', 'entry_date' => '2026-11-01']);
        $this->entry('usd', ['type' => 'payroll', 'title' => 'ليلى', 'amount' => '50', 'entry_date' => '2026-11-30']);
        $this->entry('usd', ['type' => 'refund', 'amount' => '10', 'entry_date' => '2026-12-31']);
        $this->entry('lbp', ['type' => 'expense', 'title' => 'توصيل', 'amount' => '1,000,000', 'entry_date' => '2026-11-15']);

        $november = $this->report('usd', '2026-11-01', '2026-11-30');
        $this->assertSame([100.5, 0.0, 20.25, 50.0, 30.25], [$november['sales'], $november['refunds'], $november['expenses'], $november['payroll'], $november['profit']]);
        $this->assertSame([0.0, 70.25, -70.25, 100.5], [$november['collected'], $november['paidOut'], $november['cash'], $november['receivable']]);

        $december = $this->report('usd', '2026-12-01', '2026-12-31');
        $this->assertSame([-10.0, 40.0, 30.0, 60.5], [$december['profit'], $december['collected'], $december['cash'], $december['receivable']]);
        $this->assertSame(['2026-11', '2026-12'], $this->report('usd', '2026-01-01', '2026-12-31')['months']->keys()->all());
        $this->assertSame(8000000.0, $this->report('lbp', '2026-11-01', '2026-11-30')['profit']);

        // تعديل التاريخ بينقل المبلغ لشهر تاني
        $rent = AccountEntry::where('title', 'إيجار')->sole();
        $this->put("/admin/accounts/entries/$rent->id", ['title' => 'إيجار', 'amount' => '20.25', 'entry_date' => '2026-10-31'])
            ->assertRedirect('/admin/accounts/usd/expense?from=2026-10-01&to=2026-10-31');
        $this->assertSame(50.5, $this->report('usd', '2026-11-01', '2026-11-30')['profit']);

        $this->get('/admin/accounts/usd?from=2026-11-01&to=2026-11-30')->assertOk()->assertSee('صافي الربح')->assertSee('$50.50')->assertDontSee('ل.ل');
        $this->get('/admin/accounts/usd')->assertOk()->assertSee('صافي الخسارة')->assertSee('-$10');
        $this->get('/admin/accounts/lbp?from=2026-11-01&to=2026-11-30')->assertSee('8,000,000 ل.ل')->assertDontSee('$');
        $this->get('/admin/accounts/eur')->assertNotFound();
    }

    public function test_receivables_go_up_and_down(): void
    {
        $omar = Customer::create(['name' => 'عمر']);
        $this->post("/admin/customers/$omar->id/orders", ['details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '100', 'currency' => 'usd'])->assertSessionHasNoErrors();
        $order = CustomerOrder::sole();
        $this->entry('usd', ['type' => 'charge', 'customer_id' => $omar->id, 'amount' => '30', 'entry_date' => '2026-12-01']);
        $this->entry('usd', ['type' => 'payment', 'customer_id' => $omar->id, 'amount' => '50', 'entry_date' => '2026-12-10']);
        $this->entry('lbp', ['type' => 'payment', 'customer_id' => $omar->id, 'amount' => '500000', 'entry_date' => '2026-12-10']);
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_debt', 'amount' => '15', 'entry_date' => '2026-12-11'])->assertSessionHasNoErrors();
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_cash', 'amount' => '5', 'entry_date' => '2026-12-12'])->assertSessionHasNoErrors();

        $usd = new Accounts('usd');
        $this->assertEquals(['plus' => 130, 'minus' => 65, 'balance' => 65], $usd->balances()[$omar->id]);
        $this->assertEquals([30, 130, 80, 65], $usd->statement($omar)->pluck('balance')->all());
        $this->assertEquals(-500000, (new Accounts('lbp'))->balances()[$omar->id]['balance']);
        // الدين السابق والدفعات ما بيدخلوا بالربح
        $december = $this->report('usd', '2026-12-01', '2026-12-31');
        $this->assertSame([80.0, 45.0], [$december['profit'], $december['cash']]);

        $this->get('/admin/accounts/usd/receivables')->assertOk()->assertSee('عمر')->assertSee('$65');
        $this->get("/admin/accounts/usd/receivables?customer=$omar->id")->assertOk()->assertSee('كشف الحساب')->assertSee('+$100');
        $this->get("/admin/customers/$omar->id/edit")->assertOk()->assertSee('$65')->assertSee('رصيد للزبون');
        $this->get('/admin/orders')->assertOk()->assertSee('مرتجع نقداً');
        foreach (['expense', 'payroll', 'refund'] as $type) {
            $this->get("/admin/accounts/usd/$type")->assertOk();
        }

        // حذف الطلب أو الزبون ممنوع إذا بيخرّب الحسابات
        $this->delete("/admin/orders/$order->id")->assertSessionHas('bad');
        $this->delete("/admin/customers/$omar->id")->assertSessionHas('bad');
        $this->put("/admin/orders/$order->id", ['details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '100', 'currency' => 'lbp'])->assertSessionHasErrors('currency');
        $this->put("/admin/orders/$order->id", ['details' => 'كيك', 'ordered_on' => '2026-12-05'])->assertSessionHasErrors('currency');
        $this->put("/admin/orders/$order->id", ['details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '110', 'currency' => 'usd'])->assertSessionHasNoErrors();
        $this->assertEquals(75, $usd->balances()[$omar->id]['balance']);

        $payment = AccountEntry::where(['type' => 'payment', 'currency' => 'usd'])->sole();
        $this->delete("/admin/accounts/entries/$payment->id")->assertSessionHas('ok');
        $this->assertEquals(125, $usd->balances()[$omar->id]['balance']);
    }

    public function test_bad_input_is_rejected(): void
    {
        $omar = Customer::create(['name' => 'عمر']);
        $valid = ['type' => 'expense', 'title' => 'x', 'amount' => '5', 'entry_date' => '2026-12-01'];
        foreach (['amount' => ['', '0', '-5', '12,5', '1.234', 'abc'], 'entry_date' => ['', '2026-02-30', '0026-12-01'], 'title' => [''], 'type' => ['x']] as $field => $values) {
            foreach ($values as $value) {
                $this->post('/admin/accounts/usd', [$field => $value] + $valid)->assertSessionHasErrors($field);
            }
        }
        $this->post('/admin/accounts/lbp', ['amount' => '1.500'] + $valid)->assertSessionHasErrors('amount');
        $this->post('/admin/accounts/usd', ['type' => 'payment', 'amount' => '5', 'entry_date' => '2026-12-01'])->assertSessionHasErrors('customer_id');
        $this->post('/admin/accounts/usd', ['type' => 'refund', 'reduces_debt' => 1, 'amount' => '5', 'entry_date' => '2026-12-01'])->assertSessionHasErrors('customer_id');
        $this->assertSame(0, AccountEntry::count());

        $order = ['customer_id' => $omar->id, 'details' => 'كيك', 'ordered_on' => '2026-12-01', 'currency' => 'usd', 'paid_on' => '2026-12-01'];
        $this->post('/admin/orders', ['amount' => '10', 'paid_usd' => '100'] + $order)->assertSessionHasErrors('amount');
        $this->post('/admin/orders', ['paid_usd' => '10'] + $order)->assertSessionHasErrors('amount');
        $this->post('/admin/orders', ['customer_id' => ''] + $order)->assertSessionHasErrors('name');
        $this->post('/admin/customers', ['name' => 'جديد', 'amount' => '10', 'currency' => 'usd'])->assertSessionHasErrors('details');
        $this->assertSame(0, CustomerOrder::count());

        // بلا سعر: مقبول، بس التقرير بينبّه
        $this->post('/admin/orders', $order)->assertSessionHasNoErrors();
        $this->get('/admin/accounts/usd')->assertSee('طلبات بدون سعر');
        $this->get('/admin/orders?show=unpriced')->assertOk()->assertSee('بدون سعر');
        $this->get('/admin/orders?from=2026-12-02')->assertDontSee('كيك</p>', false);
        $this->get('/admin/orders/create')->assertOk();
        $this->get('/admin/accounts/usd?from=bad&to[]=x')->assertOk();
    }

    public function test_customer_pays_in_both_currencies(): void
    {
        $order = ['name' => 'سارة', 'details' => 'كيك', 'ordered_on' => '2026-12-01', 'amount' => '100', 'currency' => 'usd', 'paid_on' => '2026-12-02'];
        $this->post('/admin/orders', ['paid_usd' => '50', 'paid_lbp' => '1,790,000'] + $order)->assertSessionHasErrors('rate');
        $this->post('/admin/orders', ['paid_usd' => '50', 'paid_lbp' => '17,900,000', 'rate' => '89,500'] + $order)->assertSessionHasErrors('amount');
        $this->assertSame(0, CustomerOrder::count());
        // 50 دولار + 1,790,000 ليرة (20 دولار)
        $this->post('/admin/orders', ['paid_usd' => '50', 'paid_lbp' => '1,790,000', 'rate' => '89,500'] + $order)->assertSessionHasNoErrors();
        $sara = Customer::sole();
        $order = CustomerOrder::sole();
        $balance = fn (string $currency) => (new Accounts($currency))->balances()[$sara->id]['balance'] ?? null;
        $cash = fn (string $currency) => $this->report($currency, '2026-12-01', '2026-12-31')['cash'];
        $this->assertEquals([30, null, 50, 1790000], [$balance('usd'), $balance('lbp'), $cash('usd'), $cash('lbp')]);
        $this->assertSame([100.0, 0.0], [$this->report('usd', '2026-12-01', '2026-12-31')['profit'], $this->report('lbp', '2026-12-01', '2026-12-31')['profit']]);

        // من الطلب: ليرة بس. ومن صفحة الديون: التنين
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'payment', 'other_amount' => '900000', 'rate' => '90000', 'entry_date' => '2026-12-03'])->assertSessionHasNoErrors();
        $this->entry('usd', ['type' => 'payment', 'customer_id' => $sara->id, 'amount' => '5', 'other_amount' => '450000', 'rate' => '90000', 'entry_date' => '2026-12-04']);
        $this->assertEquals([10, 55, 3140000], [$balance('usd'), $cash('usd'), $cash('lbp')]);

        // تعديل المقبوض بيعيد الحساب
        $entry = AccountEntry::where('received_amount', 900000)->sole();
        $this->put("/admin/accounts/entries/$entry->id", ['amount' => '1,800,000', 'rate' => '90,000', 'entry_date' => '2026-12-03'])->assertSessionHasNoErrors();
        $this->assertEquals([0, 4040000], [$balance('usd'), $cash('lbp')]);

        // طلب بالليرة ودفعة بالدولار
        $this->post('/admin/orders', ['customer_id' => $sara->id, 'details' => 'كوكيز', 'ordered_on' => '2026-12-05', 'amount' => '1000000', 'currency' => 'lbp', 'paid_usd' => '10', 'rate' => '90000', 'paid_on' => '2026-12-05'])->assertSessionHasNoErrors();
        $this->assertEquals([100000, 65, 4040000], [$balance('lbp'), $cash('usd'), $cash('lbp')]);

        $count = AccountEntry::count();
        $pay = ['type' => 'payment', 'customer_id' => $sara->id, 'entry_date' => '2026-12-04'];
        $this->post('/admin/accounts/usd', $pay)->assertSessionHasErrors('amount');
        $this->post('/admin/accounts/usd', ['other_amount' => '450000', 'rate' => '89'] + $pay)->assertSessionHasErrors('rate');
        $this->post('/admin/accounts/usd', ['amount' => '5', 'other_amount' => '100', 'rate' => '90000'] + $pay)->assertSessionHasErrors('other_amount');
        $this->assertSame($count, AccountEntry::count());

        foreach (['orders', "customers/$sara->id/edit", 'accounts/usd/receivables', "accounts/usd/receivables?customer=$sara->id"] as $page) {
            $this->get("/admin/$page")->assertOk()->assertSee('على سعر صرف 90,000');
        }
        $this->get('/admin/accounts/lbp')->assertOk()->assertSee('حسابات العملة الأخرى');
    }

    public function test_refund_in_both_currencies(): void
    {
        $omar = Customer::create(['name' => 'عمر']);
        $this->post("/admin/customers/$omar->id/orders", ['details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '100', 'currency' => 'usd', 'paid_usd' => '100', 'paid_on' => '2026-12-05'])->assertSessionHasNoErrors();
        $order = CustomerOrder::sole();
        $numbers = function () {
            [$usd, $lbp] = [$this->report('usd', '2026-12-01', '2026-12-31'), $this->report('lbp', '2026-12-01', '2026-12-31')];

            return [$usd['refunds'], $usd['profit'], $usd['cash'], $lbp['profit'], $lbp['cash'], $usd['receivable']];
        };
        // 10 دولار + 900,000 ليرة (10 دولار)
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_cash', 'amount' => '10', 'other_amount' => '900,000', 'rate' => '90,000', 'entry_date' => '2026-12-06'])->assertSessionHasNoErrors();
        $this->assertEquals([20, 80, 90, 0, -900000, 0], $numbers());

        // من صفحة المرتجعات، بلا زبون وبالليرة بس
        $this->entry('usd', ['type' => 'refund', 'other_amount' => '450000', 'rate' => '90000', 'entry_date' => '2026-12-07']);
        $this->assertEquals([25, 75, 90, 0, -1350000, 0], $numbers());
        $this->get('/admin/accounts/usd/refund')->assertOk()->assertSee('أعدنا 450,000 ل.ل على سعر صرف 90,000');
        $this->get('/admin/accounts/lbp')->assertOk()->assertSee('مرتجعات العملة الأخرى');

        // التعديل: بيضل مرتجع نقدي
        $entry = AccountEntry::where('received_amount', 450000)->sole();
        $this->put("/admin/accounts/entries/$entry->id", ['amount' => '900000', 'rate' => '90000', 'reduces_debt' => 1, 'entry_date' => '2026-12-07'])->assertSessionHasNoErrors();
        $this->assertFalse($entry->fresh()->reduces_debt);
        $this->assertEquals([30, 70, 90, 0, -1800000, 0], $numbers());

        // المخصوم من الدين ما بيمس أي صندوق
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_debt', 'amount' => '5', 'entry_date' => '2026-12-08'])->assertSessionHasNoErrors();
        $this->assertEquals([35, 65, 90, 0, -1800000, -5], $numbers());

        $count = AccountEntry::count();
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_cash', 'other_amount' => '900000', 'entry_date' => '2026-12-06'])->assertSessionHasErrors('rate');
        $this->post('/admin/accounts/usd', ['type' => 'refund', 'entry_date' => '2026-12-06'])->assertSessionHasErrors('amount');
        $this->assertSame($count, AccountEntry::count());
    }

    public function test_partner_takes_a_share_of_the_profit(): void
    {
        $omar = Customer::create(['name' => 'عمر']);
        $sell = fn ($amount, $date, $currency = 'usd') => $this->post("/admin/customers/$omar->id/orders", ['details' => 'كيك', 'ordered_on' => $date, 'amount' => $amount, 'currency' => $currency])->assertSessionHasNoErrors();
        $share = fn ($from, $to, $currency = 'usd') => (new Accounts($currency))->partnerShare(new Period($from, $to));
        $sell('1000', '2026-09-30');
        $sell('200', '2026-10-31');
        $sell('300', '2026-11-01');
        $sell('9000000', '2026-11-05', 'lbp');
        $this->entry('usd', ['type' => 'expense', 'title' => 'إيجار', 'amount' => '100', 'entry_date' => '2026-11-10']);
        $this->get('/admin/accounts/usd')->assertDontSee('الباقي لصاحبة المحل');
        $this->get('/admin/accounts/usd/partner')->assertOk()->assertSee('تحديد نسبة الشريك');
        $this->post('/admin/accounts/usd', ['type' => 'partner', 'amount' => '5', 'entry_date' => '2026-11-30'])->assertSessionHas('bad');

        // 10% من أول تشرين الأول، و15% من أول تشرين الثاني
        $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => '10', 'starts_on' => '2026-10-01'])->assertSessionHasNoErrors();
        $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => '١٢%', 'starts_on' => '2026-11-01'])->assertSessionHasNoErrors();
        $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => '15', 'starts_on' => '2026-11-01'])->assertSessionHasNoErrors();
        $this->assertSame(2, PartnerShare::count());
        foreach (['101', '-5', 'x', ''] as $bad) {
            $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => $bad, 'starts_on' => '2026-12-01'])->assertSessionHasErrors('percent');
        }
        $this->assertEquals([0, 20, 30, 50], [$share('2026-09-01', '2026-09-30'), $share('2026-10-01', '2026-10-31'), $share('2026-11-01', '2026-11-30'), $share('2026-01-01', '2026-12-31')]);
        $this->assertEquals(1350000, $share('2026-11-01', '2026-11-30', 'lbp'));

        // الدفعة بتطلع من الصندوق، وما بتغيّر الربح
        $this->entry('usd', ['type' => 'partner', 'amount' => '35', 'entry_date' => '2026-11-30']);
        $november = $this->report('usd', '2026-11-01', '2026-11-30');
        $this->assertEquals([200, 30, -135], [$november['profit'], $november['partnerShare'], $november['cash']]);
        $usd = new Accounts('usd');
        $this->assertEquals(['earned' => 50, 'paid' => 35, 'balance' => 15], $usd->partnerBalance('2026-12-31'));

        // خسارة كانون بتنخصم من حصته
        $this->entry('usd', ['type' => 'payroll', 'title' => 'سعاد', 'amount' => '200', 'entry_date' => '2026-12-01']);
        $this->assertEquals(-15, $usd->partnerBalance('2026-12-31')['balance']);

        $this->get('/admin/accounts/usd/partner?from=2026-11-01&to=2026-11-30')->assertOk()->assertSee('ليلى')->assertSee('$35')->assertSee('الباقي للشريك');
        $this->get('/admin/accounts/usd?from=2026-11-01&to=2026-11-30')->assertSee('الباقي لصاحبة المحل')->assertSee('$170');
        $payout = AccountEntry::where('type', 'partner')->sole();
        $this->put("/admin/accounts/entries/$payout->id", ['amount' => '20', 'entry_date' => '2026-11-30'])->assertSessionHasNoErrors()->assertRedirectContains('/partner');
        $this->assertSame('ليلى', $payout->fresh()->title);
        auth()->logout();
        $this->post('/admin/partner')->assertRedirect('/admin/login');
    }

    public function test_money_text(): void
    {
        $this->assertSame('1500000', Money::parse('١٬٥٠٠٬٠٠٠'));
        $this->assertSame('12,5', Money::parse('12,5'));
        $this->assertSame('-$1,250.50', Money::format(-1250.5, 'usd'));
        $this->assertSame('1,500,000 ل.ل', Money::format('1500000.00', 'lbp'));
    }
}
