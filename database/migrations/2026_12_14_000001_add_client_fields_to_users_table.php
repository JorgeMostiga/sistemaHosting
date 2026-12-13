<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('client')->after('password')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->string('company', 120)->nullable()->after('phone');
            $table->string('document_type', 10)->nullable()->after('company');
            $table->string('document_number', 20)->nullable()->after('document_type')->index();
            $table->string('address', 255)->nullable()->after('document_number');
            $table->string('city', 80)->nullable()->after('address');
            $table->string('country', 2)->default('PE')->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['document_number']);
            $table->dropColumn([
                'role', 'phone', 'company', 'document_type',
                'document_number', 'address', 'city', 'country',
            ]);
        });
    }
};
