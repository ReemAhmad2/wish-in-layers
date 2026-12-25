<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TeamMember;
use App\Support\Images;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeamController extends Controller
{
    public function index()
    {
        return view('admin.team.index', ['members' => TeamMember::ordered()->get()]);
    }

    public function create()
    {
        return $this->edit(new TeamMember);
    }

    public function edit(TeamMember $member)
    {
        return view('admin.team.form', ['member' => $member]);
    }

    public function store(Request $request)
    {
        return $this->update($request, new TeamMember);
    }

    public function update(Request $request, TeamMember $member)
    {
        $data = $request->validate([
            'name.ar' => ['required', 'string', 'max:100'],
            'name.en' => ['nullable', 'string', 'max:100'],
            'role.ar' => ['required', 'string', 'max:100'],
            'role.en' => ['nullable', 'string', 'max:100'],
            'bio.ar' => ['nullable', 'string', 'max:600'],
            'bio.en' => ['nullable', 'string', 'max:600'],
            'color' => ['required', Rule::in(array_keys(config('site.team_colors')))],
            'image' => Images::RULES,
        ]);

        foreach (['name', 'role', 'bio'] as $field) {
            $member->$field = ['ar' => $data[$field]['ar'] ?? '', 'en' => $data[$field]['en'] ?? ''];
        }
        $member->color = $data['color'];
        if ($request->hasFile('image')) {
            $member->cutout = Images::isCutout($request->file('image'));
            $member->image = Images::store($request->file('image'));
        } elseif ($request->boolean('remove_image')) {
            $member->fill(['image' => null, 'cutout' => false]);
        }
        $member->save();

        return redirect()->route('admin.team.index')->with('ok', 'انحفظ «'.$member->name['ar'].'».');
    }

    public function destroy(TeamMember $member)
    {
        $member->delete();

        return redirect()->route('admin.team.index')->with('ok', 'انمحى «'.$member->name['ar'].'».');
    }

    public function move(Request $request, TeamMember $member)
    {
        $member->move($request->validate(['direction' => ['required', 'in:up,down']])['direction']);

        return back()->withFragment('t'.$member->id);
    }
}
