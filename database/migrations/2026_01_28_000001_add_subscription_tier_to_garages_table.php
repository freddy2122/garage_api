<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('garages', function (Blueprint $table) {
            $table->string('subscription_tier')->default('standard')->after('is_premium');
            $table->index('subscription_tier');
        });

        DB::table('garages')
            ->where('is_premium', true)
            ->update(['subscription_tier' => 'premium']);

        DB::table('garages')
            ->where(function ($q) {
                $q->whereNull('subscription_tier')->orWhere('subscription_tier', '');
            })
            ->update(['subscription_tier' => 'standard']);
    }

    public function down(): void
    {
        Schema::table('garages', function (Blueprint $table) {
            $table->dropIndex(['subscription_tier']);
            $table->dropColumn('subscription_tier');
        });
    }
};
