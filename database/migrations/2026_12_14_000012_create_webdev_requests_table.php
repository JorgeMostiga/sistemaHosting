<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webdev_requests', function (Blueprint $table) {
            $table->id();
            // Paquete de interés (opcional): los proyectos a medida no eligen paquete.
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('name', 150);
            $table->string('email', 190);
            $table->string('phone', 30)->nullable();
            $table->string('company', 150)->nullable();
            $table->string('project_type', 40);
            $table->string('budget_range', 30)->nullable();
            $table->string('deadline', 30)->nullable();
            $table->text('description');
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webdev_requests');
    }
};
