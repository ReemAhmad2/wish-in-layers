<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * تعبئة تجريبية للي ناقص: صور للأقسام والأصناف اللي بلا صورة، وآراء مكتوب عليها "تجريبي".
 * بيشتغل مرة وحدة، وما بيلمس صورة أو رأي موجود. ما بيشتغل لحاله على الاستضافة.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (Setting::where('key', 'demo')->exists()) {
            return;
        }
        $data = json_decode(file_get_contents(__DIR__.'/data/demo.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            foreach (Category::all() as $category) {
                $this->fill($category, $data['categories'][$category->key] ?? null);
            }
            foreach (Product::all() as $product) {
                $this->fill($product, $data['products'][$product->name['en'] ?? ''] ?? null);
            }
            if (Review::doesntExist()) {
                array_map(Review::create(...), $data['reviews']);
            }
            Setting::create(['key' => 'demo', 'value' => ['filled' => true]]);
        });
    }

    private function fill(Category|Product $model, ?string $image): void
    {
        if ($image && blank($model->image)) {
            $model->update(['image' => $image]);
        }
    }
}
