<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosting_plans', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedInteger('disk_gb');
            $table->string('disk_type', 10)->default('ssd');
            $table->unsignedInteger('bandwidth_gb')->nullable(); // null = sin medir
            $table->unsignedSmallInteger('email_accounts')->nullable(); // null = ilimitadas
            $table->unsignedSmallInteger('databases')->nullable(); // null = ilimitadas
            $table->unsignedSmallInteger('addon_domains')->nullable(); // null = ilimitados
            $table->unsignedSmallInteger('subdomains')->nullable();
            $table->boolean('ssl_included')->default(true);
            $table->string('panel', 40)->default('cPanel');
            $table->string('backup_frequency', 20)->default('daily');
            $table->string('location', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_plans');
    }
};
