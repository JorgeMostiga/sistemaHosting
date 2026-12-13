<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webdev_requests', function (Blueprint $table) {
            // Cliente dueño del proyecto (nullable: las cotizaciones públicas son de visitantes)
            // y orden que lo originó cuando se contrata un paquete desde el checkout.
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('webdev_requests', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['order_id']);
            $table->dropIndex(['user_id', 'status']);
            $table->dropColumn(['user_id', 'order_id']);
        });
    }
};
