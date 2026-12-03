<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->unsignedBigInteger('active_tenant_guard')->nullable()->storedAs("CASE WHEN status = 'active' THEN user_id ELSE NULL END");
            $table->unique('active_tenant_guard');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenancies', function (Blueprint $table) {
            $table->dropUnique(['active_tenant_guard']);
            $table->dropColumn('active_tenant_guard');
        });
    }
};
