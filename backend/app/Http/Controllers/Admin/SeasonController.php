<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Season;
use App\Support\Text;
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
            ...Text::rules('name', 60),
            'icon' => ['required', Rule::in(array_keys(config('site.icons')))],
        ]);
        $season->fill([
            'name' => Text::clean($data['name']),
            'icon' => $data['icon'],
            'active' => $request->boolean('active'),
        ])->save();

        return redirect()->route('admin.seasons.index')->with('ok', 'تم حفظ موسم «'.$season->name['ar'].'».');
    }

    public function destroy(Season $season)
    {
        $season->delete();

        return redirect()->route('admin.seasons.index')->with('ok', 'تم حذف موسم «'.$season->name['ar'].'». أصبحت أصنافه متوفرة طوال السنة.');
    }
}
