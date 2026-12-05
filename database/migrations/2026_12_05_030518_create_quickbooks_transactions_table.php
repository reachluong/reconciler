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
        Schema::create('quickbooks_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('source', 30)->nullable(); // Bank, QuickBooks, etc.
            $table->date('txn_date')->nullable();
            $table->string('txn_type', 50)->nullable(); // Deposit, Payment, etc.
            $table->text('description')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('category', 100)->nullable();
            $table->timestamps();

            $table->index(['txn_date', 'amount']); // Index for faster queries
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quickbooks_transactions');
    }
};
