<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('garage_id')->constrained('garages')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('nom_client');
            $table->string('telephone_client')->nullable();

            $table->string('service');
            $table->text('description')->nullable();

            $table->string('adresse')->nullable();
            $table->string('ville')->nullable();
            $table->string('pays')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->string('statut')->default('nouvelle');
            $table->text('note_interne')->nullable();

            $table->timestamps();

            $table->index(['garage_id', 'statut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
