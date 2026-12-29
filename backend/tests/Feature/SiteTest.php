<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\Product;
use App\Models\Review;
use App\Models\Season;
use App\Models\Setting;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\SiteData;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create());
    }

    private function onSite(string $english): array
    {
        return collect(SiteData::store()['products'])->firstWhere('name.en', $english);
    }

    public function test_demo_data_fills_only_what_is_missing_once_and_can_be_cleared(): void
    {
        $before = Product::whereNotNull('image')->where('image', '!=', '')->pluck('image', 'id');
        $kept = Product::whereNull('image')->orWhere('image', '')->first();
        $kept->update(['image' => 'uploads/client.jpg']);

        $this->seed(DemoSeeder::class);

        $this->assertSame('uploads/client.jpg', $kept->fresh()->image);
        $this->assertEquals($before, Product::findMany($before->keys())->pluck('image', 'id'));
        foreach ([...Category::all(), ...Product::all()] as $row) {
            $this->assertNotEmpty($row->image, $row->name['en']);
            if (str_starts_with($row->image, 'img/')) {
                $this->assertFileExists(public_path($row->image));
            }
        }
        $this->assertSame(3, Review::count());
        $this->assertArrayNotHasKey('demo', SiteData::store());

        // العميل محى الآراء: التحديث الجاي ما بيرجّعها
        Review::query()->delete();
        $this->seed(DemoSeeder::class);
        $this->assertSame(0, Review::count());

        Review::create(['name' => 'زبونة', 'text' => 'رأي حقيقي']);
        $this->artisan('site:clear-demo')->assertSuccessful();
        $this->assertSame(0, Product::where('image', 'like', 'img/demo/%')->count());
        $this->assertSame('uploads/client.jpg', $kept->fresh()->image);
        $this->assertSame(1, Review::count());
    }

    /** المحتوى والمتوفر بالموقع الجديد لازم يكون متل store.json القديم تماماً. */
    public function test_seeded_site_matches_the_old_store_json(): void
    {
        if (! is_file($path = base_path('../store.json'))) {
            $this->markTestSkipped('The old static site is gone.');
        }
        $old = json_decode(file_get_contents($path), true);
        $new = SiteData::store();

        $dropFrench = function (array $node) use (&$dropFrench) {
            unset($node['fr']);

            return array_map(fn ($child) => is_array($child) ? $dropFrench($child) : $child, $node);
        };
        $new = $dropFrench($new);
        foreach (['hero', 'design', 'kitchen'] as $section) {
            $this->assertEquals($old[$section], $new[$section]);
        }
        $pick = fn ($rows, $keys) => array_map(fn ($r) => array_intersect_key($r, array_flip($keys)), $rows);
        $this->assertEquals($old['categories'], $pick($new['categories'], ['key', 'name', 'image', 'available']));
        $this->assertEquals($pick($old['products'], ['name', 'category', 'image']), $pick($new['products'], ['name', 'category', 'image']));

        $closed = collect($old['categories'])->where('available', false)->pluck('key');
        foreach ($old['products'] as $i => $product) {
            $this->assertSame($product['available'] && ! $closed->contains($product['category']), $new['products'][$i]['available']);
            $this->assertSame((bool) $product['image'], $new['products'][$i]['featured']);
        }
    }

    public function test_every_editable_text_is_seeded(): void
    {
        foreach (config('site.content') as $section => $schema) {
            $this->assertEqualsCanonicalizing(array_keys($schema['fields']), array_keys(Setting::section($section)), $section);
        }
    }

    public function test_seeding_again_keeps_the_clients_edits(): void
    {
        Product::first()->update(['name' => ['ar' => 'جديد', 'en' => 'New']]);
        Setting::find('hero')->update(['value' => ['line1' => ['ar' => 'غير', 'en' => 'Other']]]);
        $count = Product::count();

        $this->seed(ContentSeeder::class);

        $this->assertSame($count, Product::count());
        $this->assertSame('New', Product::first()->name['en']);
        $this->assertSame('Other', Setting::section('hero')['line1']['en']);
        $this->assertArrayHasKey('line2', Setting::section('hero'));
    }

    public function test_public_pages_load(): void
    {
        $this->get('/')->assertOk()->assertSee('const D=', false);
        $this->get('/about')->assertOk();
        $this->get('/about.html')->assertRedirect('/about');
    }

    public function test_dashboard_needs_login(): void
    {
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->patchJson('/admin/toggle/product/1', ['field' => 'available', 'on' => false])->assertUnauthorized();
        $this->put('/admin/content/hero')->assertRedirect('/admin/login');
    }

    /** مجلد بـ public بنفس اسم رابط بيخلّي السيرفر يرجّع 404 بدل الصفحة. */
    public function test_public_folders_do_not_shadow_routes(): void
    {
        foreach (['admin', 'about'] as $path) {
            $this->assertFileDoesNotExist(public_path($path));
        }
    }

    public function test_login_works_and_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'a@example.com', 'password' => 'right-password']);
        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'right-password'])->assertRedirect('/admin/products');
        $this->post('/admin/logout')->assertRedirect('/admin/login');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => 'a@example.com', 'password' => 'right-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_every_dashboard_page_loads(): void
    {
        $this->admin();
        [$product, $category, $season] = [Product::first()->id, Category::first()->id, Season::first()->id];
        $pages = ['products', 'products/home', 'products/create', "products/$product/edit", 'categories', 'categories/create', "categories/$category/edit", 'team', 'team/create', 'seasons', 'seasons/create', "seasons/$season/edit", 'reviews', 'customers', 'customers/create', 'password'];
        foreach (array_keys(config('site.content')) as $section) {
            $pages[] = "content/$section";
        }
        foreach ($pages as $page) {
            $this->get("/admin/$page")->assertOk();
        }
        $this->get('/admin/content/nope')->assertNotFound();
    }

    public function test_sidebar_marks_the_open_page_and_keeps_its_title(): void
    {
        $pages = ['orders' => 'الطلبات', 'customers' => 'الزبائن', 'rate' => 'سعر الصرف', 'products' => 'الأصناف', 'reviews' => 'آراء الزبائن', 'content/hero' => 'أعلى الصفحة'];
        foreach ($pages as $page => $title) {
            $html = $this->admin()->get("/admin/$page")->assertOk()->assertSee("<h1>$title</h1>", false)->getContent();
            $this->assertSame(1, substr_count($html, 'aria-current="page"'), $page);
            $this->assertMatchesRegularExpression('/aria-current="page"\s*>'.$title.'</u', $html);
        }
    }

    public function test_availability_switches(): void
    {
        $cookie = Product::where('name->en', 'Classic cookies')->first();
        $this->assertTrue($this->onSite('Classic cookies')['available']);

        $this->admin()->patchJson("/admin/toggle/product/{$cookie->id}", ['field' => 'available', 'on' => false])->assertOk();
        $this->assertFalse($this->onSite('Classic cookies')['available']);
        $this->patchJson("/admin/toggle/product/{$cookie->id}", ['field' => 'category_id', 'on' => true])->assertUnprocessable();
    }

    public function test_lighting_a_season_opens_its_products(): void
    {
        $winter = Season::where('key', 'winter')->first();
        $this->assertFalse($this->onSite('Cinnamon cake')['available']);

        $this->admin()->patchJson("/admin/toggle/season/{$winter->id}", ['on' => true])->assertOk();
        $this->assertTrue($this->onSite('Cinnamon cake')['available']);
        $this->assertFalse($this->onSite('Ice cream filled cake')['available']);
        $this->assertSame(['winter'], $this->onSite('Cinnamon cake')['seasons']);

        // صنف بقسم عادي، صار صيفي والصيف مطفي
        $cookie = Product::where('name->en', 'Classic cookies')->first();
        $summer = Season::where('key', 'summer')->first();
        $this->patchJson("/admin/toggle/product/{$cookie->id}/season/{$summer->id}", ['on' => true])->assertOk();
        $this->assertFalse($this->onSite('Classic cookies')['available']);
        // وإذا كمان شتوي، بيرجع متوفر
        $this->patchJson("/admin/toggle/product/{$cookie->id}/season/{$winter->id}", ['on' => true])->assertOk();
        $this->assertTrue($this->onSite('Classic cookies')['available']);
    }

    public function test_product_create_replace_photo_and_delete(): void
    {
        Storage::fake('uploads');
        $this->admin();
        $category = Category::where('key', 'cookie')->first();
        $data = ['name' => ['ar' => 'كوكيز تجربة', 'en' => ''], 'category_id' => $category->id, 'available' => 1];

        $this->post('/admin/products', $data + ['image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $product = Product::latest('id')->first();
        $first = $product->image;
        Storage::disk('uploads')->assertExists(substr($first, 8));
        $this->assertStringContainsString('/uploads/', $product->imageUrl());

        $this->put("/admin/products/{$product->id}", $data + ['image' => UploadedFile::fake()->image('b.png')])->assertSessionHasNoErrors();
        Storage::disk('uploads')->assertMissing(substr($first, 8));

        $this->put("/admin/products/{$product->id}", $data + ['image' => UploadedFile::fake()->create('x.php', 5, 'application/x-php')])->assertSessionHasErrors('image');

        $this->delete("/admin/products/{$product->id}");
        $this->assertModelMissing($product);
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $category = Category::first();
        $this->admin()->delete("/admin/categories/{$category->id}")->assertSessionHas('bad');
        $this->assertModelExists($category);
    }

    public function test_team_comes_from_the_dashboard(): void
    {
        Storage::fake('uploads');
        $this->get('/')->assertOk()->assertSee('Sara');
        $this->get('/about')->assertOk()->assertDontSee('Sara')->assertDontSee('Ninar');

        $png = function (bool $transparent) {
            $image = imagecreatetruecolor(20, 20);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, imagecolorallocatealpha($image, 200, 50, 50, $transparent ? 127 : 0));
            ob_start();
            imagepng($image);

            return UploadedFile::fake()->createWithContent('p.png', ob_get_clean());
        };
        $data = ['name' => ['ar' => 'هادي'], 'role' => ['ar' => 'خبّاز'], 'color' => 'gold'];
        $this->admin()->post('/admin/team', $data + ['image' => $png(true)])->assertSessionHasNoErrors();
        $member = TeamMember::latest('id')->first();
        $this->assertTrue($member->cutout);
        $this->put("/admin/team/{$member->id}", $data + ['image' => $png(false)])->assertSessionHasNoErrors();
        $this->assertFalse($member->refresh()->cutout);
        $this->get("/admin/team/{$member->id}/edit")->assertOk();
        $this->post('/admin/team', ['color' => 'nope'] + $data)->assertSessionHasErrors('color');

        // الشخصيات المؤقتة ما بترجع بعد ما العميل يمحيها، وملفاتها الأصلية بتضل
        TeamMember::all()->each->delete();
        $this->seed(ContentSeeder::class);
        $this->assertSame(0, TeamMember::count());
        $this->assertFileExists(public_path('img/team/1.png'));
        $this->get('/about')->assertOk();
    }

    public function test_everything_is_seeded_in_three_languages(): void
    {
        $check = function (array $node, string $path) use (&$check) {
            if (isset($node['ar'])) {
                foreach (['ar', 'en', 'fr'] as $lang) {
                    $this->assertNotEmpty($node[$lang] ?? null, "$path.$lang");
                }

                return;
            }
            foreach (array_filter($node, is_array(...)) as $key => $child) {
                $check($child, "$path.$key");
            }
        };
        $check(SiteData::store(), 'store');
        $check($this->get('/about')->viewData('about'), 'about');
    }

    public function test_french_is_added_to_an_older_database_without_touching_edits(): void
    {
        [$plain, $edited, $cleared] = Product::ordered()->take(3)->get()->all();
        $plain->update(['name' => ['ar' => $plain->name['ar'], 'en' => $plain->name['en']]]);
        $edited->update(['name' => ['ar' => 'اسم جديد', 'en' => $edited->name['en']]]);
        $cleared->update(['name' => ['fr' => ''] + $cleared->name]);

        $this->seed(ContentSeeder::class);

        $this->assertSame('Gâteau de fête multicolore', $plain->refresh()->name['fr']);
        $this->assertArrayNotHasKey('fr', $edited->refresh()->name);
        $this->assertSame('', $cleared->refresh()->name['fr']);
    }

    public function test_new_about_text_replaces_only_the_untouched_old_one(): void
    {
        $migration = require database_path('migrations/2026_12_25_200000_update_about_lead.php');
        $about = Setting::find('about');
        $new = $about->value['lead'];
        $old = ['ar' => 'Wish in Layers محل حلويات بدده، الكورة. منحضّر كل طلب على ذوقك.', 'en' => 'Wish in Layers is a sweets shop in Dedde, Koura. Every order is made your way.'];

        $about->update(['value' => ['lead' => $old] + $about->value]);
        $migration->up();
        $this->assertEquals($new, Setting::section('about')['lead']);

        $edited = ['ar' => 'نص العميل'] + $old;
        $about->refresh()->update(['value' => ['lead' => $edited] + $about->value]);
        $migration->up();
        $this->assertEquals($edited, Setting::section('about')['lead']);
    }

    public function test_review_photo_is_optional(): void
    {
        Storage::fake('uploads');
        $this->admin()->post('/admin/reviews', ['name' => 'هبة', 'text' => 'طيب'])->assertSessionHasNoErrors();
        $this->assertStringEndsWith('/img/avatar.svg', SiteData::store()['reviews'][0]['image']);

        $review = Review::first();
        $this->put("/admin/reviews/{$review->id}", ['text' => 'طيب', 'image' => UploadedFile::fake()->image('h.jpg')])->assertSessionHasNoErrors();
        $this->assertStringContainsString('/uploads/', SiteData::store()['reviews'][0]['image']);
        $this->get('/admin/reviews')->assertOk();

        $this->put("/admin/reviews/{$review->id}", ['text' => 'طيب', 'remove_image' => 1]);
        $this->assertStringEndsWith('/img/avatar.svg', SiteData::store()['reviews'][0]['image']);
        $this->assertSame([], Storage::disk('uploads')->allFiles());
    }

    public function test_drag_and_drop_order_is_saved(): void
    {
        $in = fn (string $key) => Category::where('key', $key)->first()->products->pluck('id')->all();
        $home = fn () => Product::where('featured', true)->ordered()->pluck('id')->all();
        [$a, $b, $c] = $in('cookie');
        $tarts = $in('tart');
        $this->patchJson('/admin/reorder/products', ['ids' => [$c, $a, $b]])->assertUnauthorized();

        $this->admin()->patchJson('/admin/reorder/products', ['ids' => [$c, $a, $b]])->assertOk();
        $this->assertSame([$c, $a, $b], $in('cookie'));
        $this->assertSame($tarts, $in('tart'));

        $reversed = array_reverse($home());
        $this->patchJson('/admin/reorder/products', ['ids' => $reversed])->assertOk();
        $this->assertSame($reversed, $home());

        foreach (['categories' => Category::class, 'seasons' => Season::class, 'team' => TeamMember::class] as $type => $model) {
            $ids = $model::ordered()->pluck('id')->reverse()->values()->all();
            $this->patchJson("/admin/reorder/$type", ['ids' => $ids])->assertOk();
            $this->assertSame($ids, $model::ordered()->pluck('id')->all());
        }
        $this->patchJson('/admin/reorder/users', ['ids' => [1]])->assertNotFound();
        $this->patchJson('/admin/reorder/team', ['ids' => ['x']])->assertUnprocessable();
    }

    public function test_content_forms_save_unchanged_and_validate(): void
    {
        Storage::fake('uploads');
        $this->admin();
        foreach (array_keys(config('site.content')) as $section) {
            $before = Setting::section($section);
            $input = array_diff_key($before, array_filter(config("site.content.$section.fields"), fn ($f) => $f[1] === 'image'));
            $this->put("/admin/content/$section", $input)->assertSessionHasNoErrors();
            $this->assertEquals($before, Setting::section($section), $section);
        }

        $contact = Setting::section('contact');
        $this->put('/admin/content/contact', ['instagram' => 'javascript:alert(1)'] + $contact)->assertSessionHasErrors('instagram');
        $this->put('/admin/content/contact', ['whatsapp' => '+961 70 111 222'] + $contact);
        $this->assertSame('96170111222', Setting::section('contact')['whatsapp']);

        $design = Setting::section('design');
        $this->put('/admin/content/design', ['title' => $design['title'], 'text' => $design['text'], 'image1' => UploadedFile::fake()->image('n.jpg')])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('uploads/', Setting::section('design')['image1']);
        $this->assertSame($design['image2'], Setting::section('design')['image2']);
    }

    public function test_standard_arabic_replaces_only_untouched_labels(): void
    {
        $migration = require database_path('migrations/2026_12_25_400000_use_standard_arabic_labels.php');
        $labels = Setting::find('labels');
        $value = $labels->value;
        $value['cSend']['ar'] = 'ابعت';
        $value['all']['ar'] = 'نص العميل';
        $labels->update(['value' => $value]);

        $migration->up();

        $this->assertSame('إرسال', Setting::section('labels')['cSend']['ar']);
        $this->assertSame('Send', Setting::section('labels')['cSend']['en']);
        $this->assertSame('نص العميل', Setting::section('labels')['all']['ar']);
    }

    public function test_customers_and_their_orders_stay_private(): void
    {
        Storage::fake('local');
        $photo = fn () => UploadedFile::fake()->image('c.jpg', 50, 50);
        $this->get('/admin/customers')->assertRedirect('/admin/login');

        $this->admin()->post('/admin/customers', [
            'name' => 'زبون تجربة', 'phone' => '+961 3 123 456', 'image' => $photo(),
            'details' => 'كيك شوكولا', 'ordered_on' => '2026-12-01',
        ])->assertSessionHasNoErrors();
        $customer = Customer::sole();
        $this->assertSame('كيك شوكولا', $customer->orders()->sole()->details);

        // نفس الرقم بكتابة تانية: ما بينضاف مرتين
        $this->post('/admin/customers', ['name' => 'غيره', 'phone' => '٠٣ ١٢٣ ٤٥٦'])->assertSessionHasErrors('phone');
        $this->put("/admin/customers/$customer->id", ['name' => 'زبون تجربة', 'phone' => '03123456'])->assertSessionHasNoErrors();

        $this->post("/admin/customers/$customer->id/orders", ['details' => 'كوكيز', 'ordered_on' => '2026-12-20', 'image' => $photo()])->assertSessionHasNoErrors();
        $this->post("/admin/customers/$customer->id/orders", ['details' => '', 'ordered_on' => 'x'])->assertSessionHasErrors(['details', 'ordered_on']);
        $order = $customer->orders()->first();
        $this->assertSame('كوكيز', $order->details);

        $this->get('/admin/customers?q=03123')->assertSee('زبون تجربة')->assertSee('طلب مرتين')->assertSee('20/12/2026');
        $this->get('/admin/customers?q=nobody')->assertDontSee('زبون تجربة');
        $this->get("/admin/customers/$customer->id/edit")->assertSee('كيك شوكولا')->assertSee('كوكيز');
        $this->get("/admin/customers/$customer->id/photo")->assertOk();
        $this->get("/admin/orders/$order->id/photo")->assertOk();
        $this->get('/')->assertDontSee('زبون تجربة');

        $old = $customer->fresh()->image;
        $this->put("/admin/customers/$customer->id", ['name' => 'زبون تجربة', 'remove_image' => 1])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($old);

        auth()->logout();
        $this->get("/admin/orders/$order->id/photo")->assertRedirect('/admin/login');

        $this->admin()->delete("/admin/customers/$customer->id");
        $this->assertSame(0, CustomerOrder::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
