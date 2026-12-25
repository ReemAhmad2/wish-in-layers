<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Season;
use App\Support\Images;
use App\Support\Text;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', ['categories' => Category::with('seasons')->withCount('products')->ordered()->get()]);
    }

    public function create()
    {
        return $this->edit(new Category);
    }

    public function edit(Category $category)
    {
        return view('admin.categories.form', ['category' => $category, 'seasons' => Season::ordered()->get()]);
    }

    public function store(Request $request)
    {
        return $this->update($request, new Category);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            ...Text::rules('name', 150),
            'image' => Images::RULES,
            'seasons' => ['array'],
            'seasons.*' => ['exists:seasons,id'],
        ]);

        $category->fill([
            'name' => Text::clean($data['name']),
            'available' => $request->boolean('available'),
        ]);
        if ($request->hasFile('image')) {
            $category->image = Images::store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $category->image = null;
        }
        $category->save();
        $category->seasons()->sync($data['seasons'] ?? []);

        return redirect()->route('admin.categories.index')->with('ok', 'تم حفظ قسم «'.$category->name['ar'].'».');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('bad', 'يوجد أصناف ضمن «'.$category->name['ar'].'». انقلها إلى قسم آخر أو احذفها أولاً.');
        }
        $category->delete();

        return redirect()->route('admin.categories.index')->with('ok', 'تم حذف قسم «'.$category->name['ar'].'».');
    }
}
