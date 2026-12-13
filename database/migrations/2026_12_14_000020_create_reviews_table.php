<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Reseña general de la plataforma (null) o de un producto concreto.
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5 (validado en el FormRequest)
            $table->string('title', 120)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending'); // pending|approved|rejected
            $table->boolean('is_featured')->default(false);
            $table->string('admin_note', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['product_id', 'status']);
            // Una reseña por usuario y producto. Con product_id NULL MySQL permite
            // varias filas: la unicidad de la reseña general se valida en el FormRequest.
            $table->unique(['user_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
