<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 30)->default('CUSTOMER')->after('password')->index();
            $table->string('company_name', 150)->nullable()->after('role');
            $table->string('phone', 30)->nullable()->after('company_name');
            $table->boolean('is_active')->default(true)->after('phone')->index();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'company_name', 'phone', 'is_active']);
        });
    }
};
