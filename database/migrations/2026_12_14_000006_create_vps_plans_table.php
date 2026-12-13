<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vps_plans', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('vcpu');
            $table->decimal('ram_gb', 5, 1);
            $table->unsignedInteger('disk_gb');
            $table->string('disk_type', 10)->default('nvme');
            $table->decimal('bandwidth_tb', 6, 2)->nullable(); // null = sin medir
            $table->unsignedTinyInteger('ipv4_addresses')->default(1);
            $table->string('virtualization', 20)->default('KVM');
            $table->json('os_options')->nullable();
            $table->boolean('root_access')->default(true);
            $table->boolean('managed')->default(false);
            $table->string('location', 80)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vps_plans');
    }
};
