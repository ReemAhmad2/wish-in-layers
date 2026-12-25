<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Season;
use App\Models\TeamMember;
use Illuminate\Http\Request;

/** السحب والإفلات: بيوصل الترتيب الجديد كلائحة أرقام، وبينحفظ فوراً. */
class ReorderController extends Controller
{
    private const MODELS = [
        'products' => Product::class,
        'categories' => Category::class,
        'seasons' => Season::class,
        'team' => TeamMember::class,
    ];

    public function __invoke(Request $request, string $type)
    {
        $model = self::MODELS[$type] ?? abort(404);
        $ids = $request->validate(['ids' => ['required', 'array', 'max:1000'], 'ids.*' => ['integer', 'distinct']])['ids'];
        $model::reorder($ids);

        return ['ok' => true];
    }
}
