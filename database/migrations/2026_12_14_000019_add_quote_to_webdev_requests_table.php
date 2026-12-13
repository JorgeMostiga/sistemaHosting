<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webdev_requests', function (Blueprint $table) {
            // Fase 4: cotización del equipo (monto ofertado y cuándo se cotizó).
            $table->decimal('quoted_amount', 10, 2)->nullable()->after('status');
            $table->timestamp('quoted_at')->nullable()->after('quoted_amount');
        });
    }

    public function down(): void
    {
        Schema::table('webdev_requests', function (Blueprint $table) {
            $table->dropColumn(['quoted_amount', 'quoted_at']);
        });
    }
};
