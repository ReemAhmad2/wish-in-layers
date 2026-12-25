<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Console\Command;

/** بيشيل صور وآراء DemoSeeder بس. اللي حطه العميل بيضل. */
class ClearDemo extends Command
{
    protected $signature = 'site:clear-demo';

    protected $description = 'Remove the demo photos and demo reviews, keeping everything the client added';

    public function handle(): int
    {
        $photos = 0;
        foreach ([Category::class, Product::class] as $model) {
            $photos += $model::where('image', 'like', 'img/demo/%')->update(['image' => null]);
        }
        $demo = json_decode(file_get_contents(database_path('seeders/data/demo.json')), true, flags: JSON_THROW_ON_ERROR);
        $reviews = Review::whereIn('text', array_column($demo['reviews'], 'text'))->delete();
        $this->info("Removed $photos demo photos and $reviews demo reviews.");

        return self::SUCCESS;
    }
}
