<?php

namespace Database\Seeders;

use App\Imports\CitiesImport;
use App\Imports\StatesImport;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Facades\Excel;

class StateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        try {

            $states = public_path('sql/states-csv.csv');
            Excel::import(new StatesImport, $states);


        } catch (\Exception $e) {
            Log::error('An error occurred while syncing Data: ' . $e->getMessage() . " Line " . $e->getLine() . " File " . $e->getFile());
        }
    }
}
