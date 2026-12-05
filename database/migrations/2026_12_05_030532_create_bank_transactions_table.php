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
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('account_type', 20)->default('checking'); // Checking, Credit, etc.
            $table->date('txn_date')->nullable();
            $table->text('description')->nullable(); 
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('category', 100)->nullable(); // Get from bank statement
            $table->string('status', 20)->default('pending'); // pending, approved, excluded
            $table->timestamps();

            $table->index(['txn_date', 'amount']); // Index for faster queries
            $table->index('status'); // Index for status filtering
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bank_transactions');
    }
};
