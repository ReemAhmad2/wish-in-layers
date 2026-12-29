<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // الطلبات القديمة بلا سعر: بتضل متل ما هي، وما بتدخل بالحسابات لحتى ينحطلها سعر
        Schema::table('customer_orders', function (Blueprint $table) {
            $table->decimal('amount', 15, 2)->nullable();
            $table->string('currency', 3)->nullable();
        });

        Schema::create('account_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('currency', 3);
            $table->decimal('amount', 15, 2);
            // التاريخ اللي بيختاره المستخدم. كل الحسابات عليه، مش على created_at
            $table->date('entry_date');
            $table->string('title', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->boolean('reduces_debt')->default(false);
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('customer_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->index(['currency', 'type', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_entries');
        Schema::table('customer_orders', fn (Blueprint $table) => $table->dropColumn(['amount', 'currency']));
    }
};
