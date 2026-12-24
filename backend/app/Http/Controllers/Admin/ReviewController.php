<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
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
        $review->fill($request->validate(['name' => ['nullable', 'string', 'max:100'], 'text' => ['required', 'string', 'max:1000']]))->save();

        return redirect()->route('admin.reviews.index')->with('ok', 'انحفظ الرأي.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('ok', 'انمحى الرأي.');
    }
}
