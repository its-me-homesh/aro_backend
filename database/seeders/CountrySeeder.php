<?php

namespace Database\Seeders;

use App\Imports\CountriesImport;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class CountrySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

        try {
            $countries = public_path('sql/countries-csv.csv');
            Excel::import(new CountriesImport, $countries);
        } catch (\Exception $e) {
            Log::error('An error occurred while syncing Data: ' . $e->getMessage() . " Line " . $e->getLine() . " File " . $e->getFile());
        }
    }
}
