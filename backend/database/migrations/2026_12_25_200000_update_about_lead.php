<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

/** نص التعريف الجديد بصفحة "من نحنا". بينحط بس إذا العميل ما عدّل القديم. */
return new class extends Migration
{
    public function up(): void
    {
        $about = Setting::find('about');
        $lead = $about?->value['lead'] ?? [];
        if (($lead['ar'] ?? '') !== 'Wish in Layers محل حلويات بدده، الكورة. منحضّر كل طلب على ذوقك.'
            || ($lead['en'] ?? '') !== 'Wish in Layers is a sweets shop in Dedde, Koura. Every order is made your way.') {
            return;
        }

        $new = json_decode(file_get_contents(database_path('seeders/data/content.json')), true)['settings']['about'];
        $about->update(['value' => ['lead' => $new['lead']] + $about->value]);
    }
};
