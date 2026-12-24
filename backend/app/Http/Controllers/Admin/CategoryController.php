<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Season;
use App\Support\Images;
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
            'name.ar' => ['required', 'string', 'max:150'],
            'name.en' => ['nullable', 'string', 'max:150'],
            'image' => Images::RULES,
            'seasons' => ['array'],
            'seasons.*' => ['exists:seasons,id'],
        ]);

        $category->fill([
            'name' => ['ar' => $data['name']['ar'], 'en' => $data['name']['en'] ?? ''],
            'available' => $request->boolean('available'),
        ]);
        if ($request->hasFile('image')) {
            $category->image = Images::store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $category->image = null;
        }
        $category->save();
        $category->seasons()->sync($data['seasons'] ?? []);

        return redirect()->route('admin.categories.index')->with('ok', 'انحفظ قسم «'.$category->name['ar'].'».');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('bad', 'في أصناف تحت «'.$category->name['ar'].'». انقلها لقسم تاني أو امحيها أول.');
        }
        $category->delete();

        return redirect()->route('admin.categories.index')->with('ok', 'انمحى قسم «'.$category->name['ar'].'».');
    }

    public function move(Request $request, Category $category)
    {
        $category->move($request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back()->withFragment('c'.$category->id);
    }
}
