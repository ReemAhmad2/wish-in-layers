<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Season;
use App\Models\Setting;
use App\Models\TeamMember;

/** بيجمّع محتوى الموقع بنفس شكل store.json القديم، حتى يضل الديزاين متل ما هو. */
class SiteData
{
    public static function store(): array
    {
        $settings = Setting::pluck('value', 'key');
        foreach (['hero' => ['image'], 'design' => ['image1', 'image2']] as $section => $images) {
            $value = $settings[$section] ?? [];
            foreach ($images as $image) {
                $value[$image] = Images::url($value[$image] ?? '');
            }
            $settings[$section] = $value;
        }

        return [
            ...$settings->except(['about', 'demo', 'exchange']),
            'seasons' => Season::ordered()->get()->map(fn (Season $s) => [
                'key' => $s->key,
                'name' => $s->name,
                'active' => $s->active,
                'color' => $s->iconData()['color'],
                'icon' => $s->iconData()['path'],
            ])->all(),
            'categories' => Category::with('seasons')->ordered()->get()->map(fn (Category $c) => [
                'key' => $c->key,
                'name' => $c->name,
                'image' => $c->imageUrl(),
                'available' => $c->isOrderable(),
                'seasons' => $c->seasons->pluck('key')->all(),
            ])->all(),
            'products' => Product::with(['seasons', 'category.seasons'])->ordered()->get()->map(fn (Product $p) => [
                'name' => $p->name,
                'category' => $p->category->key,
                'image' => $p->imageUrl(),
                'available' => $p->isOrderable(),
                'featured' => $p->featured,
                'seasons' => ($p->seasons->isEmpty() ? $p->category->seasons : $p->seasons)->pluck('key')->all(),
            ])->all(),
            'team' => TeamMember::ordered()->get()->map(fn (TeamMember $m) => [
                'name' => $m->name,
                'role' => $m->role,
                'bio' => $m->bio,
                'image' => $m->imageUrl(),
                'cutout' => $m->cutout,
                'color' => $m->colorHex(),
            ])->all(),
            'reviews' => Review::latest()->latest('id')->get()->map(fn (Review $r) => [
                'name' => $r->name,
                'text' => $r->text,
                'image' => Images::url($r->image ?: Review::DEFAULT_IMAGE),
            ])->all(),
        ];
    }
}
