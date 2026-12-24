<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Season;
use App\Support\Images;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** كل شي بشاشة وحدة: المواسم، وتحتها كل قسم مع أصنافه. */
    public function index()
    {
        return view('admin.products.index', [
            'seasons' => Season::ordered()->get(),
            'categories' => Category::with(['seasons', 'products.seasons'])->ordered()->get(),
        ]);
    }

    /** ترتيب الأصناف اللي بأول الصفحة. */
    public function home()
    {
        return view('admin.products.home', [
            'products' => Product::with('category')->where('featured', true)->ordered()->get(),
        ]);
    }

    public function create(Request $request)
    {
        return $this->form(new Product(['category_id' => $request->integer('category') ?: null]));
    }

    public function edit(Product $product)
    {
        return $this->form($product);
    }

    private function form(Product $product)
    {
        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::ordered()->get(),
            'seasons' => Season::ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Product);
    }

    public function update(Request $request, Product $product)
    {
        return $this->save($request, $product);
    }

    private function save(Request $request, Product $product)
    {
        $data = $request->validate([
            'name.ar' => ['required', 'string', 'max:150'],
            'name.en' => ['nullable', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'image' => Images::RULES,
            'seasons' => ['array'],
            'seasons.*' => ['exists:seasons,id'],
        ]);

        $product->fill([
            'name' => ['ar' => $data['name']['ar'], 'en' => $data['name']['en'] ?? ''],
            'category_id' => $data['category_id'],
            'available' => $request->boolean('available'),
            'featured' => $request->boolean('featured'),
        ]);
        if ($request->hasFile('image')) {
            $product->image = Images::store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $product->image = null;
        }
        $product->save();
        $product->seasons()->sync($data['seasons'] ?? []);

        return redirect(route('admin.products.index').'#c'.$product->category_id)->with('ok', 'انحفظ «'.$product->name['ar'].'».');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect(route('admin.products.index').'#c'.$product->category_id)->with('ok', 'انمحى «'.$product->name['ar'].'».');
    }

    public function move(Request $request, Product $product)
    {
        $data = $request->validate(['direction' => ['required', 'in:up,down'], 'home' => ['boolean']]);
        $within = ! empty($data['home'])
            ? Product::where('featured', true)
            : Product::where('category_id', $product->category_id);
        $product->move($data['direction'], $within);

        return back()->withFragment('p'.$product->id);
    }
}
