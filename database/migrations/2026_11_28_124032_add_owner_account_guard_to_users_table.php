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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('owner_account_guard')->nullable()->storedAs("CASE WHEN role = 'owner' THEN 1 ELSE NULL END");
            $table->unique('owner_account_guard');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['owner_account_guard']);
            $table->dropColumn('owner_account_guard');
        });
    }
};
