<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeasonController extends Controller
{
    public function index()
    {
        return view('admin.seasons.index', ['seasons' => Season::ordered()->get()]);
    }

    public function create()
    {
        return $this->edit(new Season);
    }

    public function edit(Season $season)
    {
        return view('admin.seasons.form', ['season' => $season]);
    }

    public function store(Request $request)
    {
        return $this->update($request, new Season);
    }

    public function update(Request $request, Season $season)
    {
        $data = $request->validate([
            'name.ar' => ['required', 'string', 'max:60'],
            'name.en' => ['nullable', 'string', 'max:60'],
            'icon' => ['required', Rule::in(array_keys(config('site.icons')))],
        ]);
        $season->fill([
            'name' => ['ar' => $data['name']['ar'], 'en' => $data['name']['en'] ?? ''],
            'icon' => $data['icon'],
            'active' => $request->boolean('active'),
        ])->save();

        return redirect()->route('admin.seasons.index')->with('ok', 'انحفظ موسم «'.$season->name['ar'].'».');
    }

    public function destroy(Season $season)
    {
        $season->delete();

        return redirect()->route('admin.seasons.index')->with('ok', 'انمحى موسم «'.$season->name['ar'].'». أصنافه صارت لكل السنة.');
    }
}
