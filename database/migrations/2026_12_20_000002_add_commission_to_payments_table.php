<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->unsignedBigInteger('platform_fee')->default(0)->after('gross_amount');
            $table->unsignedBigInteger('owner_amount')->nullable()->after('platform_fee');
        });

        // Transaksi lama dibuat sebelum ada komisi: seluruh nilai tetap milik owner.
        DB::table('payments')->update(['owner_amount' => DB::raw('gross_amount')]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['platform_fee', 'owner_amount']);
        });
    }
};
