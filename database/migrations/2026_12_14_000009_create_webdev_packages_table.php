<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webdev_packages', function (Blueprint $table) {
            $table->foreignId('product_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('package'); // package | custom (cotización)
            $table->unsignedTinyInteger('pages_included')->nullable();
            $table->unsignedTinyInteger('estimated_weeks')->nullable();
            $table->unsignedTinyInteger('revisions')->nullable();
            $table->unsignedTinyInteger('support_months')->default(0);
            $table->boolean('cms_included')->default(false);
            $table->boolean('seo_basic')->default(true);
            $table->unsignedTinyInteger('hosting_months')->default(0); // hosting bonificado
            $table->json('tech_stack')->nullable();
            $table->text('scope_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webdev_packages');
    }
};
