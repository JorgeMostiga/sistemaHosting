<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('software_systems', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('current_version', 20)->nullable();
            $table->string('license_model', 20)->default('one_time');
            $table->string('license_scope', 20)->default('single_site');
            $table->string('delivery', 20)->default('installation');
            $table->string('demo_url', 255)->nullable();
            $table->boolean('installation_included')->default(true);
            $table->unsignedTinyInteger('support_months')->default(3);
            $table->unsignedTinyInteger('updates_months')->default(12);
            $table->json('requirements')->nullable();
            $table->json('modules')->nullable();
            $table->json('screenshots')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('software_systems');
    }
};
