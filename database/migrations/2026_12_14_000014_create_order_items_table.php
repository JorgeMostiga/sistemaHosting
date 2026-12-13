<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20); // product|domain
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tld_id')->nullable()->constrained('tlds')->nullOnDelete();
            $table->string('name'); // snapshot del nombre al momento de la compra
            $table->string('description')->nullable(); // ciclo / años / categoría
            $table->string('cycle', 20)->nullable(); // BillingCycle (productos)
            $table->unsignedInteger('years')->default(1); // dominios
            $table->unsignedInteger('qty')->default(1); // licencias de sistemas
            $table->decimal('unit_price', 10, 2);
            $table->decimal('setup_fee', 10, 2)->default(0);
            $table->decimal('renewal_price', 10, 2)->nullable();
            $table->decimal('line_total', 10, 2);
            $table->json('meta')->nullable(); // type, provisioning_mode, action, tld, delivery, version…
            $table->timestamps();

            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
