<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tlds', function (Blueprint $table) {
            $table->id();
            $table->string('tld', 30)->unique(); // sin punto inicial: com, pe, com.pe
            $table->string('category', 20)->default('gtld');
            $table->unsignedTinyInteger('min_years')->default(1);
            $table->unsignedTinyInteger('max_years')->default(10);
            $table->decimal('register_price', 10, 2);
            $table->decimal('renew_price', 10, 2);
            $table->decimal('transfer_price', 10, 2);
            $table->string('currency', 3)->default('PEN');
            $table->decimal('promo_register_price', 10, 2)->nullable();
            $table->date('promo_until')->nullable();
            $table->string('whois_server', 120)->nullable();
            $table->boolean('requires_documents')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tlds');
    }
};
