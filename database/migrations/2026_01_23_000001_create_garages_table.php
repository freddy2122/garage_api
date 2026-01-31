<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('garages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete()->unique();

            $table->string('raison_sociale');
            $table->string('rccm_ifu');
            $table->string('pays');
            $table->string('ville');
            $table->string('adresse');
            $table->string('telephone');
            $table->string('email');

            $table->json('services')->nullable();
            $table->text('description')->nullable();
            $table->text('horaires')->nullable();

            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->string('legal_document_path')->nullable();
            $table->string('audio_path')->nullable();

            $table->string('status')->default('pending');
            $table->timestamp('validated_at')->nullable();
            $table->text('rejection_reason')->nullable();

            $table->boolean('is_premium')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('garages');
    }
};
