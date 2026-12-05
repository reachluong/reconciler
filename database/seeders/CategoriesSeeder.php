<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategoriesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get json file
        $json = file_get_contents(database_path('seeders/data/categories.json'));

        // Decode json to $records
        $records = json_decode($json, true)['RECORDS'] ?? json_decode($json, true);

        // Insert records into the database
        foreach ($records as $record) { 
            Category::updateOrCreate(['name' => trim($record['name'])], [
                'description' => ($record['description'] ?? '') ?: null,
            ]);
        }
    }
}
