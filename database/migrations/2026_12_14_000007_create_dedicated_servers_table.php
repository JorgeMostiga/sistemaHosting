<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dedicated_servers', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('cpu_model', 120);
            $table->unsignedTinyInteger('cpu_cores');
            $table->unsignedTinyInteger('cpu_threads')->nullable();
            $table->unsignedSmallInteger('ram_gb');
            $table->string('ram_type', 20)->nullable();
            $table->json('storage'); // [{type: nvme, size_gb: 960, count: 2}, ...]
            $table->string('raid', 20)->nullable();
            $table->unsignedInteger('uplink_mbps')->nullable();
            $table->decimal('traffic_tb', 6, 2)->nullable(); // null = sin medir
            $table->unsignedTinyInteger('ipv4_addresses')->default(1);
            $table->string('datacenter', 120);
            $table->string('location', 80);
            $table->unsignedTinyInteger('setup_days')->default(1);
            $table->unsignedSmallInteger('stock')->nullable(); // null = bajo pedido
            $table->boolean('managed')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dedicated_servers');
    }
};
