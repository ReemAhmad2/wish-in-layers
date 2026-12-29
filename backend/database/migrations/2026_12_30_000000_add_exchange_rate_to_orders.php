<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** كل طلب بيحفظ سعر الصرف اللي انعمل عليه، حتى تغيير السعر ما يغيّر القديم. */
    public function up(): void
    {
        Schema::table('customer_orders', fn (Blueprint $table) => $table->unsignedInteger('rate')->nullable());

        // اللي قبل هالتحديث: سعر أول دفعة بالعملة التانية على الطلب، وإلا 90,000
        foreach (DB::table('customer_orders')->whereNotNull('amount')->pluck('id') as $id) {
            $rate = DB::table('account_entries')->where('customer_order_id', $id)->whereNotNull('rate')->orderBy('id')->value('rate') ?? 90000;
            DB::table('customer_orders')->where('id', $id)->update(['rate' => $rate]);
            DB::table('account_entries')->where('customer_order_id', $id)->whereNull('rate')->update(['rate' => $rate]);
        }
        DB::table('account_entries')->whereNull('rate')->update(['rate' => 90000]);
    }

    public function down(): void
    {
        DB::table('account_entries')->whereNull('received_currency')->update(['rate' => null]);
        Schema::table('customer_orders', fn (Blueprint $table) => $table->dropColumn('rate'));
    }
};
