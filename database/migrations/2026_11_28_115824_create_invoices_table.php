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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenancy_id')->constrained()->restrictOnDelete();
            $table->date('period_month')->comment('Normalized to the first day of the billing month.');
            $table->unsignedBigInteger('room_fee');
            $table->unsignedBigInteger('utility_fee')->default(0);
            $table->unsignedBigInteger('total_amount')->storedAs('room_fee + utility_fee');
            $table->date('due_date');
            $table->string('status')->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->string('payment_method')->nullable();
            $table->timestamps();

            $table->unique(['tenancy_id', 'period_month']);
            $table->index(['status', 'due_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
