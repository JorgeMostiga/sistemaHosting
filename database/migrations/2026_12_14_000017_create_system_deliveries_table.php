<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('system_version_id')->nullable()->constrained('system_versions')->nullOnDelete();
            $table->string('license_key', 60)->unique();
            $table->unsignedInteger('licenses')->default(1);
            $table->string('delivery_method', 20); // download|installation|saas
            $table->string('status', 20)->default('pending'); // pending|delivered
            $table->string('download_url')->nullable();
            $table->json('access')->nullable(); // URL SaaS, credenciales, datos de instalación…
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['service_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_deliveries');
    }
};
