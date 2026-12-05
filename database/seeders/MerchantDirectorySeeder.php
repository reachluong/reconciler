<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\MerchantDirectory;

class MerchantDirectorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $json = file_get_contents(database_path('seeders/data/merchant.json/merchant_directory.json'));
        $records = json_decode($json, true)['RECORDS'] ?? json_decode($json, true);

        foreach ($records as $record) {
            MerchantDirectory::updateOrCreate([
                'name' => trim($record['name']),
            ], [
                'description' => $record['description'] ?: null,
                'suggested_category' => $record['suggested_category'] ?: null,
            ]);
        }
    }
}
