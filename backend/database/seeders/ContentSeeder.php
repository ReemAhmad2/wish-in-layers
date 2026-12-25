<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Season;
use App\Models\Setting;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * كل محتوى الموقع من data/content.json.
 * بيشتغل على داتابيز فاضية بس: إعادة تشغيله ما بتمسح تعديلات العميل.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/content.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            // الفريق انضاف بعد أول نسخة: بينعبّى أول مرة بس، حتى لو العميل محى الشخصيات المؤقتة بعدين
            $firstTeam = ! isset(Setting::section('labels')['teamT']);

            // نص جديد انضاف بتحديث لاحق بينزاد لحاله، والموجود ما بينلمس
            foreach ($data['settings'] as $key => $value) {
                $setting = Setting::firstOrNew(['key' => $key]);
                $setting->fill(['value' => ($setting->value ?? []) + $value])->save();
            }

            if ($firstTeam && TeamMember::doesntExist()) {
                foreach ($data['team'] as $i => $member) {
                    TeamMember::create([...$member, 'position' => $i + 1]);
                }
            }

            if (Category::exists() || Season::exists()) {
                $this->command?->info('Content already there, products and categories left untouched.');

                return;
            }

            $seasons = [];
            foreach ($data['seasons'] as $i => $season) {
                $seasons[$season['key']] = Season::create([...$season, 'position' => $i + 1])->id;
            }

            $categories = [];
            foreach ($data['categories'] as $i => $row) {
                $category = Category::create([...Arr::except($row, 'seasons'), 'position' => $i + 1]);
                $category->seasons()->attach(array_map(fn ($key) => $seasons[$key], $row['seasons'] ?? []));
                $categories[$row['key']] = $category->id;
            }

            foreach ($data['products'] as $i => $row) {
                Product::create([...Arr::except($row, 'category'), 'category_id' => $categories[$row['category']], 'position' => $i + 1]);
            }

            foreach ($data['reviews'] as $review) {
                Review::create($review);
            }
        });
    }
}
