<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Season;
use Illuminate\Http\Request;

/** المفاتيح والحلقات اللي بتنحفظ فوراً بلا ما تفتح صفحة. */
class ToggleController extends Controller
{
    public function product(Request $request, Product $product)
    {
        $data = $request->validate(['field' => ['required', 'in:available,featured'], 'on' => ['required', 'boolean']]);
        $product->update([$data['field'] => $data['on']]);

        return ['ok' => true];
    }

    public function category(Request $request, Category $category)
    {
        $category->update(['available' => $request->validate(['on' => ['required', 'boolean']])['on']]);

        return ['ok' => true];
    }

    public function season(Request $request, Season $season)
    {
        $season->update(['active' => $request->validate(['on' => ['required', 'boolean']])['on']]);

        return ['ok' => true];
    }

    public function productSeason(Request $request, Product $product, Season $season)
    {
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];
        $on ? $product->seasons()->syncWithoutDetaching([$season->id]) : $product->seasons()->detach($season->id);

        return ['ok' => true];
    }
}
