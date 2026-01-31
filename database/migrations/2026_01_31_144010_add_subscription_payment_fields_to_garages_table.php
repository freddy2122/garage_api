<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('garages', function (Blueprint $table) {
            $table->string('subscription_status')->nullable()->after('subscription_tier'); // 'active', 'expired', 'pending', 'cancelled'
            $table->date('subscription_start_date')->nullable()->after('subscription_status');
            $table->date('subscription_end_date')->nullable()->after('subscription_start_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('garages', function (Blueprint $table) {
            $table->dropColumn(['subscription_status', 'subscription_start_date', 'subscription_end_date']);
        });
    }
};
