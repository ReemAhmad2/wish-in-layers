<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * دفعة بغير عملة الدين: amount و currency هني اللي نزل من الدين،
     * و received هو اللي انقبض فعلاً ودخل صندوق عملته، و rate سعر الدولار يومها.
     */
    public function up(): void
    {
        Schema::table('account_entries', function (Blueprint $table) {
            $table->decimal('received_amount', 15, 2)->nullable();
            $table->string('received_currency', 3)->nullable()->index();
            $table->unsignedInteger('rate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('account_entries', function (Blueprint $table) {
            $table->dropIndex(['received_currency']);
            $table->dropColumn(['received_amount', 'received_currency', 'rate']);
        });
    }
};
