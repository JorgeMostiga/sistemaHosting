<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 30)->unique(); // HS-000001
            $table->string('status', 20)->default('pending'); // pending|paid|provisioning|active|cancelled
            $table->string('currency', 3)->default('PEN');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('setup_total', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('billing_name', 150);
            $table->string('billing_email', 190);
            $table->string('billing_document', 30)->nullable();
            $table->string('billing_phone', 30)->nullable();
            $table->string('billing_address')->nullable();
            $table->string('billing_city', 80)->nullable();
            $table->string('billing_country', 2)->default('PE');
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
