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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('garage_id')->constrained('garages')->onDelete('cascade');
            $table->string('subscription_tier'); // 'standard' or 'premium'
            $table->decimal('amount', 10, 2); // Montant en FCFA
            $table->string('status')->default('pending'); // 'pending', 'completed', 'failed', 'cancelled'
            $table->string('fedapay_transaction_id')->nullable(); // ID de transaction FedaPay
            $table->string('fedapay_payment_token')->nullable(); // Token de paiement FedaPay
            $table->json('fedapay_response')->nullable(); // Réponse complète de FedaPay
            $table->date('subscription_start_date')->nullable();
            $table->date('subscription_end_date')->nullable();
            $table->timestamps();
            
            $table->index('garage_id');
            $table->index('status');
            $table->index('fedapay_transaction_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
