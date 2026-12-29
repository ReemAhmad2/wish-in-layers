<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** نسبة الشريك من تاريخ معيّن. نسبة جديدة = سطر جديد، حتى الأرباح القديمة تضل على نسبتها. */
    public function up(): void
    {
        Schema::create('partner_shares', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->decimal('percent', 5, 2);
            $table->date('starts_on')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_shares');
    }
};
