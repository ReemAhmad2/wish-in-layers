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

            $this->addFrench($data);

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

    /**
     * الفرنسي انضاف بعد أول نسخة. بينعبّى للنصوص الموجودة اللي العميل ما غيّرها،
     * والنص اللي غيّره بيضل بلا فرنسي حتى ما تطلع ترجمة لنص قديم.
     */
    private function addFrench(array $data): void
    {
        $known = [];
        $collect = function (array $node) use (&$collect, &$known) {
            if (isset($node['ar'], $node['fr'])) {
                $known[$node['ar'].'|'.$node['en']] = $node['fr'];

                return;
            }
            array_map($collect, array_filter($node, is_array(...)));
        };
        $collect($data);

        $fill = function (mixed $node) use (&$fill, $known) {
            if (! is_array($node)) {
                return $node;
            }
            if (isset($node['ar']) && ! array_key_exists('fr', $node)) {
                $french = $known[$node['ar'].'|'.($node['en'] ?? '')] ?? null;

                return $french === null ? $node : $node + ['fr' => $french];
            }

            return array_map($fill, $node);
        };

        Setting::all()->each(fn ($row) => $row->update(['value' => $fill($row->value)]));
        foreach ([Category::class, Product::class, Season::class] as $model) {
            $model::all()->each(fn ($row) => $row->update(['name' => $fill($row->name)]));
        }
        TeamMember::all()->each(fn ($row) => $row->update(['name' => $fill($row->name), 'role' => $fill($row->role), 'bio' => $fill($row->bio)]));
    }
}
