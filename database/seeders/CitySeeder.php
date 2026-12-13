<?php

namespace Database\Seeders;

use App\Imports\CitiesImport;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class CitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {
            $cities = public_path('sql/cities-csv.csv');
            Excel::import(new CitiesImport, $cities);
        } catch (\Exception $e) {
            Log::error('An error occurred while syncing Data: ' . $e->getMessage()." Line ". $e->getLine(). " File ". $e->getFile());
        }
    }
}
