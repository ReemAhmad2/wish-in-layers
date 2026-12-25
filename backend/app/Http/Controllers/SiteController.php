<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\TeamMember;
use App\Support\SiteData;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', ['store' => SiteData::store()]);
    }

    public function about()
    {
        $labels = Setting::section('labels');

        return view('site.about', ['about' => [
            'text' => Setting::section('about') + array_intersect_key($labels, array_flip(['back', 'wa', 'teamT', 'teamP'])),
            'team' => TeamMember::ordered()->get()->map(fn (TeamMember $m) => [
                'name' => $m->name,
                'role' => $m->role,
                'bio' => $m->bio,
                'image' => $m->imageUrl(),
                'cutout' => $m->cutout,
                'color' => $m->colorHex(),
            ])->all(),
            'whatsapp' => Setting::section('contact')['whatsapp'] ?? '',
        ]]);
    }
}
