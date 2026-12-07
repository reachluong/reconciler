<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Nette\Schema\Schema as NetteSchema;

return new class extends Migration
{
    protected array $tables = [
        'bank_transactions',
        'quickbooks_transactions',
        'categories',
        'merchant_directories'
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add uuid column (nullable)
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table){
                    $table->uuid('uuid')->nullable()->unique();
                });

                // Create uuid for all Data
                DB::table($tableName)->whereNull('uuid')->orderby('id')->chunk(100, function ($rows) use ($tableName) {
                   foreach ($rows as $row) {
                    DB::table($tableName)
                        ->where('id', $row->id)
                        ->update(['uuid' => (string) Str::uuid()]);
                   } 
                });
            }
        }

        // 2. Create sync_outbox tabl
        Schema::create('sync_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('table_name');
            $table->string('action'); // 'upsert' | 'delete' | 'bulk_upsert'
            $table->json('payload');
            $table->timestamps();
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sync_outbox');

        foreach ($this->tables as $tableName) {
            if (Schema::hasColumn($tableName, 'uuid')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('uuid');
                });
            }
        }
    }
};
