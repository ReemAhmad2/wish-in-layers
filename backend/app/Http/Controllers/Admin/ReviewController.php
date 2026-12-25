<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Support\Images;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index()
    {
        return view('admin.reviews', ['reviews' => Review::latest()->latest('id')->get()]);
    }

    public function store(Request $request)
    {
        return $this->update($request, new Review);
    }

    public function update(Request $request, Review $review)
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'text' => ['required', 'string', 'max:1000'],
            'image' => Images::RULES,
        ]);
        $review->fill(['name' => $data['name'] ?? null, 'text' => $data['text']]);
        if ($request->hasFile('image')) {
            $review->image = Images::store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $review->image = null;
        }
        $review->save();

        return redirect()->route('admin.reviews.index')->with('ok', 'تم حفظ الرأي.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('ok', 'تم حذف الرأي.');
    }
}
