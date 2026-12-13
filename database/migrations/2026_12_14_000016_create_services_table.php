<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20); // hosting|vps|dedicated|domain|system|web_dev
            $table->string('name'); // plan, dominio o sistema (snapshot)
            $table->string('domain_name')->nullable(); // dominio principal / dominio registrado
            $table->string('status', 20)->default('pending'); // pending|provisioning|active|suspended|expired|cancelled
            $table->string('cycle', 20)->nullable(); // BillingCycle
            $table->unsignedInteger('years')->default(1); // dominios
            $table->unsignedInteger('qty')->default(1); // licencias
            $table->decimal('price', 10, 2)->default(0); // por ciclo (o total si es pago único)
            $table->decimal('renewal_price', 10, 2)->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable(); // null = no vence (pago único / proyecto)
            $table->boolean('auto_renew')->default(true);
            $table->json('meta')->nullable(); // panel, IP, licencia, notas de aprovisionamiento…
            $table->timestamps();

            $table->index(['user_id', 'kind', 'status']);
            $table->index('expires_at');
            $table->index('domain_name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
