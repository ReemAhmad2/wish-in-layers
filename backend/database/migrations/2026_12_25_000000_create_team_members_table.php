<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('role');
            $table->json('bio');
            $table->string('image', 1000)->nullable();
            $table->boolean('cutout')->default(false);
            $table->string('color')->default('pink');
            $table->unsignedInteger('position')->default(0)->index();
            $table->timestamps();
        });

        // نصوص "من نحنا" القديمة كان فيها اسم شخص. بتتبدّل بس إذا العميل ما عدّلها.
        if ($about = Setting::find('about')) {
            $new = json_decode(file_get_contents(database_path('seeders/data/content.json')), true)['settings']['about'];
            $value = $about->value;
            foreach (['lead' => 'نينار', 'text1' => 'نينار'] as $field => $old) {
                if (str_contains($value[$field]['ar'] ?? '', $old)) {
                    $value[$field] = $new[$field];
                }
            }
            $about->update(['value' => $value]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
