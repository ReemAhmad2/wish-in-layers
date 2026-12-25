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
        $kitchen = Setting::section('kitchen');

        return view('site.about', ['about' => [
            'text' => Setting::section('about') + array_intersect_key($labels, array_flip(['back', 'wa'])) + ['kitchen' => $kitchen['title'] ?? []],
            'steps' => $kitchen['steps'] ?? [],
            'whatsapp' => Setting::section('contact')['whatsapp'] ?? '',
        ]]);
    }
}
