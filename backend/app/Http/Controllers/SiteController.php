<?php

namespace App\Http\Controllers;

use App\Models\Setting;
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
            'text' => Setting::section('about') + ['back' => $labels['back'] ?? null, 'wa' => $labels['wa'] ?? null],
            'whatsapp' => Setting::section('contact')['whatsapp'] ?? '',
        ]]);
    }
}
