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
use App\Support\Rate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** سعر الصرف بالاختبارات 90,000 إلا إذا تغيّر. */
class AccountsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-29 12:00');
        $this->actingAs(User::factory()->create());
    }

    private function entry(array $data): void
    {
        $this->post('/admin/accounts', $data)->assertSessionHasNoErrors()->assertRedirect();
    }

    private function sell(array $data = [], string $name = 'سارة'): CustomerOrder
    {
        $customer = Customer::firstOrCreate(['name' => $name]);
        $this->post('/admin/orders', $data + ['customer_id' => $customer->id, 'details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '20', 'currency' => 'usd', 'paid_on' => '2026-12-05'])
            ->assertSessionHasNoErrors()->assertSessionHas('ok');

        return CustomerOrder::latest('id')->first();
    }

    private function report(string $from = '2026-12-01', string $to = '2026-12-31'): array
    {
        return (new Accounts)->report(new Period($from, $to));
    }

    /** [صندوق الدولار، صندوق الليرة] */
    private function cash(): array
    {
        return array_column($this->report()['cash'], 'net');
    }

    /** [باقي الدولار، باقي الليرة] على الزبون */
    private function left(CustomerOrder $order): array
    {
        return array_values((new Accounts)->balances()[$order->customer_id]);
    }

    public function test_needs_login(): void
    {
        auth()->logout();
        foreach (['orders', 'accounts', 'accounts/receivables', 'accounts/payroll', 'rate'] as $page) {
            $this->get("/admin/$page")->assertRedirect('/admin/login');
        }
        $this->post('/admin/accounts', ['type' => 'expense'])->assertRedirect('/admin/login');
        $this->put('/admin/rate', ['rate' => 1000])->assertRedirect('/admin/login');
        $this->assertSame(90000, Rate::current());
    }

    public function test_one_order_paid_in_both_currencies(): void
    {
        // 10 دولار + 300,000 ليرة (3.33) من طلب 20
        $order = $this->sell(['paid_usd' => '10', 'paid_lbp' => '٣٠٠٬٠٠٠']);
        $this->assertSame(1, CustomerOrder::count());
        $this->assertEquals(6.67, $order->load('entries')->due());
        $this->assertEquals([10, 300000], $this->cash());
        $report = $this->report();
        $this->assertEquals([1, ['usd' => 20, 'lbp' => 1800000], ['usd' => 20, 'lbp' => 1800000]], [$report['orders'], $report['sales'], $report['profit']]);

        $this->get('/admin/orders')->assertOk()->assertSee('$20')->assertSee('1,800,000 ل.ل')->assertSee('$6.67')->assertSee('600,000 ل.ل')->assertSee('قبضنا 300,000 ل.ل');
        $this->get('/admin/accounts')->assertOk()->assertSee('$20')->assertSee('1,800,000 ل.ل')->assertSee('300,000 ل.ل');

        // دفع مليون وأخد 400,000: الحساب بيسكّر على الصفر
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'payment', 'paid_lbp' => '1,000,000', 'entry_date' => '2026-12-06'])->assertSessionHasNoErrors();
        $this->assertEquals([[0, 0], [10, 900000]], [$this->left($order), $this->cash()]);
        $this->get('/admin/orders')->assertSee('مدفوع بالكامل');
    }

    public function test_change_goes_back_to_the_customer(): void
    {
        // طلب 20 دولار، أعطى 100: الباقي 80
        $order = $this->sell(['paid_usd' => '100']);
        $this->assertEquals([[0, 0], [20, 0]], [$this->left($order), $this->cash()]);

        // نفس الشي، والباقي كله ليرة: 80 × 90,000
        $order = $this->sell(['paid_usd' => '100', 'back_lbp' => '7,200,000'], 'عمر');
        $this->assertEquals([[0, 0], [120, -7200000]], [$this->left($order), $this->cash()]);
        $this->get('/admin/orders')->assertOk()->assertSee('الباقي المُعاد للزبون')->assertSee('أعدنا 7,200,000 ل.ل');
        $this->get("/admin/accounts/receivables?customer=$order->customer_id")->assertOk()->assertSee('الباقي المُعاد للزبون');

        // الباقي مقسوم: 50 دولار + 2,700,000
        $order = $this->sell(['paid_usd' => '100', 'back_usd' => '50', 'back_lbp' => '2700000'], 'ليلى');
        $this->assertEquals([[0, 0], [170, -9900000]], [$this->left($order), $this->cash()]);

        // دفع ليرة بس: الباقي ليرة
        $order = $this->sell(['paid_lbp' => '2,000,000'], 'هبة');
        $this->assertEquals([[0, 0], [170, -8100000]], [$this->left($order), $this->cash()]);

        // الفراطة: 12.75 من 20، رجع 7 دولار بس. الصندوق فعلي، والدين صفر
        $order = $this->sell(['amount' => '12.75', 'paid_usd' => '20', 'back_usd' => '7'], 'رنا');
        $this->assertEquals([[0, 0], [183, -8100000]], [$this->left($order), $this->cash()]);

        // طلب بالليرة، والزبون دفع بالدولار
        $order = $this->sell(['amount' => '1000000', 'currency' => 'lbp', 'paid_usd' => '20'], 'منى');
        $this->assertEquals([[0, 0], [195, -8180000]], [$this->left($order), $this->cash()]);

        // على دفعة لاحقة كمان
        $order = $this->sell([], 'نور');
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'payment', 'paid_usd' => '50', 'back_usd' => '30', 'entry_date' => '2026-12-06'])->assertSessionHasNoErrors();
        $this->assertEquals([[0, 0], [215, -8180000]], [$this->left($order), $this->cash()]);

        $count = AccountEntry::count();
        $bad = ['customer_id' => $order->customer_id, 'details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '20', 'currency' => 'usd', 'paid_on' => '2026-12-05'];
        foreach ([['paid_usd' => '100', 'back_usd' => '60'], ['paid_usd' => '10', 'back_usd' => '5'], ['back_usd' => '5']] as $pay) {
            $this->post('/admin/orders', $pay + $bad)->assertSessionHasErrors('back_usd');
        }
        $this->assertSame([$count, 7], [AccountEntry::count(), CustomerOrder::count()]);
    }

    public function test_changing_the_rate_leaves_old_orders_alone(): void
    {
        $old = $this->sell(['paid_usd' => '10']);
        $this->entry(['type' => 'expense', 'title' => 'توصيل', 'paid_lbp' => '900000', 'entry_date' => '2026-12-05']);
        $before = $this->report();
        $this->get('/admin/rate')->assertOk()->assertSee('90,000');
        foreach (['', '0', 'abc', '89', '99999999'] as $bad) {
            $this->put('/admin/rate', ['rate' => $bad])->assertSessionHasErrors('rate');
        }
        $this->put('/admin/rate', ['rate' => '٨٩٬٠٠٠'])->assertSessionHas('ok');
        $this->assertSame(89000, Rate::current());
        $this->assertEquals([$before['sales'], $before['profit']], [$this->report()['sales'], $this->report()['profit']]);
        $this->assertEquals(['usd' => 20, 'lbp' => 1800000], $old->fresh()->both());

        // دفعة جديدة على الطلب القديم: على سعره القديم
        $this->post("/admin/orders/$old->id/entries", ['kind' => 'payment', 'paid_lbp' => '900000', 'entry_date' => '2026-12-06'])->assertSessionHasNoErrors();
        $this->assertEquals([0, 0], $this->left($old));
        $new = $this->sell([], 'عمر');
        $this->assertEquals(['usd' => 20, 'lbp' => 1780000], $new->both());
        $this->get('/')->assertDontSee('exchange');

        // سعر الطلب بيتعدّل، إلا إذا عليه دفعات محسوبة عليه
        $edit = ['details' => 'كيك', 'ordered_on' => '2026-12-05', 'amount' => '20', 'currency' => 'usd', 'rate' => '88,000'];
        $this->put("/admin/orders/$new->id", $edit)->assertSessionHasNoErrors();
        $this->put("/admin/orders/$old->id", $edit)->assertSessionHasErrors('rate');
        $this->assertEquals([88000, 90000], [$new->fresh()->rate, $old->fresh()->rate]);
    }

    public function test_profit_uses_the_entered_date_and_joins_currencies(): void
    {
        $this->sell(['ordered_on' => '2026-11-30', 'amount' => '100.50', 'paid_usd' => '40', 'paid_on' => '2026-12-01']);
        $this->sell(['ordered_on' => '2026-11-10', 'amount' => '٩٬٠٠٠٬٠٠٠', 'currency' => 'lbp']);
        $this->entry(['type' => 'expense', 'title' => 'إيجار', 'paid_usd' => '20.25', 'entry_date' => '2026-11-01']);
        $this->entry(['type' => 'payroll', 'title' => 'ليلى', 'paid_usd' => '50', 'paid_lbp' => '900,000', 'entry_date' => '2026-11-30']);
        $this->entry(['type' => 'refund', 'paid_usd' => '10', 'entry_date' => '2026-12-31']);

        $november = $this->report('2026-11-01', '2026-11-30');
        $this->assertSame([200.5, 0.0, 20.25, 60.0, 120.25], array_map(fn ($key) => $november[$key]['usd'], ['sales', 'refunds', 'expenses', 'payroll', 'profit']));
        $this->assertSame(10822500.0, $november['profit']['lbp']);
        $this->assertEquals([-70.25, -900000, 200.5], [$november['cash']['usd']['net'], $november['cash']['lbp']['net'], $november['receivable']['usd']]);
        $december = $this->report();
        $this->assertEquals([-10, 30, 160.5], [$december['profit']['usd'], $december['cash']['usd']['net'], $december['receivable']['usd']]);
        $this->assertSame(['2026-11', '2026-12'], $this->report('2026-01-01')['months']->keys()->all());

        // تعديل التاريخ بينقل المبلغ لشهر تاني
        $rent = AccountEntry::where('title', 'إيجار')->sole();
        $this->put("/admin/accounts/entries/$rent->id", ['title' => 'إيجار', 'amount' => '20.25', 'rate' => '90,000', 'entry_date' => '2026-10-31'])
            ->assertRedirect('/admin/accounts/expense?from=2026-10-01&to=2026-10-31');
        $this->get('/admin/accounts?from=2026-11-01&to=2026-11-30')->assertOk()->assertSee('صافي الربح')->assertSee('$140.50')->assertSee('12,645,000 ل.ل');
        $this->get('/admin/accounts')->assertOk()->assertSee('صافي الخسارة')->assertSee('-$10');
        $this->get('/admin/accounts/usd')->assertRedirect('/admin/accounts');
        $this->get('/admin/accounts/lbp')->assertRedirect('/admin/accounts');
        $this->get('/admin/accounts/eur')->assertNotFound();
    }

    public function test_receivables_go_up_and_down(): void
    {
        $order = $this->sell(['amount' => '100'], 'عمر');
        $pay = ['type' => 'payment', 'customer_id' => $order->customer_id];
        $this->entry(['type' => 'charge', 'paid_usd' => '30', 'entry_date' => '2026-12-01'] + $pay);
        // 50 دولار + 900,000 (10 دولار)
        $this->entry(['paid_usd' => '50', 'paid_lbp' => '900000', 'entry_date' => '2026-12-10'] + $pay);
        foreach (['refund_debt' => '15', 'refund_cash' => '5'] as $kind => $amount) {
            $this->post("/admin/orders/$order->id/entries", ['kind' => $kind, 'paid_usd' => $amount, 'entry_date' => '2026-12-11'])->assertSessionHasNoErrors();
        }
        $this->assertEquals([55, 0], $this->left($order));
        $this->assertEquals([30, 130], (new Accounts)->statement($order->customer)->pluck('balance.usd')->take(2)->all());
        $this->assertEquals(55, (new Accounts)->statement($order->customer)->last()['balance']['usd']);
        // الدين السابق والدفعات ما بيدخلوا بالربح، والمخصوم من الدين ما بيمس الصندوق
        $this->assertEquals([80, 45, 900000], [$this->report()['profit']['usd'], ...$this->cash()]);

        $this->get('/admin/accounts/receivables')->assertOk()->assertSee('عمر')->assertSee('$55')->assertSee('4,950,000 ل.ل');
        $this->get("/admin/accounts/receivables?customer=$order->customer_id")->assertOk()->assertSee('كشف الحساب')->assertSee('+$100');
        $this->get("/admin/customers/$order->customer_id/edit")->assertOk()->assertSee('$55');
        $this->get('/admin/orders')->assertOk()->assertSee('مرتجع نقداً');
        foreach (['expense', 'payroll', 'refund'] as $type) {
            $this->get("/admin/accounts/$type")->assertOk();
        }

        // حذف الطلب أو الزبون ممنوع إذا بيخرّب الحسابات
        $edit = ['details' => 'كيك', 'ordered_on' => '2026-12-05'];
        $this->delete("/admin/orders/$order->id")->assertSessionHas('bad');
        $this->delete("/admin/customers/$order->customer_id")->assertSessionHas('bad');
        $this->put("/admin/orders/$order->id", $edit + ['amount' => '10000', 'currency' => 'lbp'])->assertSessionHasErrors('currency');
        $this->put("/admin/orders/$order->id", $edit)->assertSessionHasErrors('currency');
        $this->put("/admin/orders/$order->id", $edit + ['amount' => '110', 'currency' => 'usd'])->assertSessionHasNoErrors();
        $this->assertEquals([65, 0], $this->left($order));

        // تعديل المقبوض بالليرة بيعيد الحساب، والزايد رصيد للزبون
        $lira = AccountEntry::where('received_currency', 'lbp')->sole();
        $this->put("/admin/accounts/entries/$lira->id", ['amount' => '1,800,000', 'rate' => '90,000', 'customer_id' => $order->customer_id, 'entry_date' => '2026-12-10'])->assertSessionHasNoErrors();
        $this->assertEquals([55, 0], $this->left($order));
        $this->entry(['paid_lbp' => '9000000', 'entry_date' => '2026-12-12'] + $pay);
        $this->assertEquals([0, -4050000], $this->left($order));
        $this->get("/admin/customers/$order->customer_id/edit")->assertSee('رصيد للزبون');
        $this->delete("/admin/accounts/entries/$lira->id")->assertSessionHas('ok');
        $this->assertEquals([20, -4050000], $this->left($order));
    }

    public function test_refund_in_both_currencies(): void
    {
        $order = $this->sell(['amount' => '100', 'paid_usd' => '100']);
        $numbers = fn () => [$this->report()['refunds']['usd'], $this->report()['profit']['usd'], ...$this->cash()];
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_cash', 'paid_usd' => '10', 'paid_lbp' => '900,000', 'entry_date' => '2026-12-06'])->assertSessionHasNoErrors();
        $this->assertEquals([20, 80, 90, -900000], $numbers());
        $this->entry(['type' => 'refund', 'paid_lbp' => '450000', 'entry_date' => '2026-12-07']);
        $this->assertEquals([25, 75, 90, -1350000], $numbers());
        $this->get('/admin/accounts/refund')->assertOk()->assertSee('أعدنا 900,000 ل.ل على سعر صرف 90,000');

        // بالعملتين ومخصوم من الدين: سطر واحد، بلا صندوق
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_debt', 'paid_usd' => '5', 'paid_lbp' => '450000', 'entry_date' => '2026-12-08'])->assertSessionHasNoErrors();
        $this->assertEquals([35, 65, 90, -1350000], $numbers());
        $this->assertEquals([-10, 0], $this->left($order));
        $this->post("/admin/orders/$order->id/entries", ['kind' => 'refund_cash', 'entry_date' => '2026-12-06'])->assertSessionHasErrors('paid_usd');
    }

    public function test_bad_input_is_rejected(): void
    {
        $omar = Customer::create(['name' => 'عمر']);
        $valid = ['type' => 'expense', 'title' => 'x', 'paid_usd' => '5', 'entry_date' => '2026-12-01'];
        foreach (['paid_usd' => ['', '0', '-5', '12,5', '1.234', 'abc'], 'paid_lbp' => ['300', '1500.5'], 'entry_date' => ['', '2026-02-30', '0026-12-01'], 'title' => [''], 'type' => ['x', 'change']] as $field => $values) {
            foreach ($values as $value) {
                $this->post('/admin/accounts', [$field => $value] + $valid)->assertSessionHasErrors($field);
            }
        }
        $this->post('/admin/accounts', ['type' => 'payment'] + $valid)->assertSessionHasErrors('customer_id');
        $this->post('/admin/accounts', ['type' => 'refund', 'reduces_debt' => 1] + $valid)->assertSessionHasErrors('customer_id');
        $this->assertSame(0, AccountEntry::count());

        $order = ['customer_id' => $omar->id, 'details' => 'كيك', 'ordered_on' => '2026-12-01', 'currency' => 'usd', 'paid_on' => '2026-12-01'];
        $this->post('/admin/orders', ['paid_usd' => '10'] + $order)->assertSessionHasErrors('amount');
        $this->post('/admin/orders', ['customer_id' => ''] + $order)->assertSessionHasErrors('name');
        $this->post('/admin/customers', ['name' => 'جديد', 'amount' => '10', 'currency' => 'usd'])->assertSessionHasErrors('details');
        $this->post('/admin/customers', ['name' => 'جديد', 'amount' => '10', 'paid_usd' => '20', 'back_usd' => '1'] + $order)->assertSessionHasErrors('back_usd');
        $this->assertSame([0, 1], [CustomerOrder::count(), Customer::count()]);

        // بلا سعر: مقبول، بس التقرير بينبّه
        $this->post('/admin/orders', $order)->assertSessionHasNoErrors();
        $this->get('/admin/accounts')->assertSee('طلبات بدون سعر');
        $this->get('/admin/orders?show=unpriced')->assertOk()->assertSee('بدون سعر');
        $this->get('/admin/orders?from=2026-12-02')->assertDontSee('كيك</p>', false);
        $this->get('/admin/orders/create')->assertOk()->assertSee('90,000');
        $this->get('/admin/accounts?from=bad&to[]=x')->assertOk();
        // زبون جديد مع طلبه ودفعته
        $this->post('/admin/customers', ['name' => 'جديد', 'amount' => '10', 'paid_usd' => '20'] + $order)->assertSessionHasNoErrors();
        $this->assertEquals([0, 0], $this->left(CustomerOrder::latest('id')->first()));
    }

    public function test_partner_takes_a_share_of_the_profit(): void
    {
        $share = fn ($from, $to) => (new Accounts)->partnerShare(new Period($from, $to))['usd'];
        $this->sell(['amount' => '1000', 'ordered_on' => '2026-09-30']);
        $this->sell(['amount' => '200', 'ordered_on' => '2026-10-31']);
        $this->sell(['amount' => '200', 'ordered_on' => '2026-11-01']);
        $this->sell(['amount' => '9000000', 'currency' => 'lbp', 'ordered_on' => '2026-11-05']);
        $this->entry(['type' => 'expense', 'title' => 'إيجار', 'paid_usd' => '100', 'entry_date' => '2026-11-10']);
        $this->get('/admin/accounts')->assertDontSee('الباقي لصاحبة المحل');
        $this->get('/admin/accounts/partner')->assertOk()->assertSee('تحديد نسبة الشريك');
        $this->post('/admin/accounts', ['type' => 'partner', 'paid_usd' => '5', 'entry_date' => '2026-11-30'])->assertSessionHas('bad');

        // 10% من أول تشرين الأول، و15% من أول تشرين الثاني
        foreach (['10' => '2026-10-01', '١٢%' => '2026-11-01', '15' => '2026-11-01'] as $percent => $date) {
            $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => (string) $percent, 'starts_on' => $date])->assertSessionHasNoErrors();
        }
        $this->assertSame(2, PartnerShare::count());
        foreach (['101', '-5', 'x', ''] as $bad) {
            $this->post('/admin/partner', ['name' => 'ليلى', 'percent' => $bad, 'starts_on' => '2026-12-01'])->assertSessionHasErrors('percent');
        }
        $this->assertEquals([0, 20, 30, 50], [$share('2026-09-01', '2026-09-30'), $share('2026-10-01', '2026-10-31'), $share('2026-11-01', '2026-11-30'), $share('2026-01-01', '2026-12-31')]);

        // الدفعة بتطلع من الصندوق، وما بتغيّر الربح
        $this->entry(['type' => 'partner', 'paid_usd' => '25', 'paid_lbp' => '900000', 'entry_date' => '2026-11-30']);
        $november = $this->report('2026-11-01', '2026-11-30');
        $this->assertEquals([200, 30, -125, -900000], [$november['profit']['usd'], $november['partnerShare']['usd'], $november['cash']['usd']['net'], $november['cash']['lbp']['net']]);
        $this->assertEquals([50, 35, 15], array_column((new Accounts)->partnerBalance('2026-12-31'), 'usd'));

        // خسارة كانون بتنخصم من حصته
        $this->entry(['type' => 'payroll', 'title' => 'سعاد', 'paid_usd' => '200', 'entry_date' => '2026-12-01']);
        $this->assertEquals(-15, (new Accounts)->partnerBalance('2026-12-31')['balance']['usd']);

        $this->get('/admin/accounts/partner?from=2026-11-01&to=2026-11-30')->assertOk()->assertSee('ليلى')->assertSee('$35')->assertSee('الباقي للشريك');
        $this->get('/admin/accounts?from=2026-11-01&to=2026-11-30')->assertSee('الباقي لصاحبة المحل')->assertSee('$170');
        $payout = AccountEntry::where(['type' => 'partner', 'currency' => 'usd'])->sole();
        $this->put("/admin/accounts/entries/$payout->id", ['amount' => '20', 'rate' => '90000', 'entry_date' => '2026-11-30'])->assertSessionHasNoErrors()->assertRedirectContains('/partner');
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
