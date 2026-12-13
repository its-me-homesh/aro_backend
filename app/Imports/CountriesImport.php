<?php

namespace App\Imports;

use App\Models\Country;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CountriesImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    public function collection(Collection $rows)
    {
        $batchSize = 1000; // Adjust the batch size as needed

        $rows->chunk($batchSize)->each(function ($chunk, $index) {
            $data = $chunk->map(function ($row) {
                return [
                    'uuid'=> (string) Str::uuid(),
                    'id' => $row['id'] ?? null,
                    'name' => $row['name'] ?? null,
                    'iso3' => $row['iso3'] ?? null,
                    'iso2' => $row['iso2'] ?? null,
                    'phonecode' => $row['phonecode'] ?? null,
                    'capital' => $row['capital'] ?? null,
                    'currency' => $row['currency'] ?? null,
                    'currency_symbol' => $row['currency_symbol'] ?? null,
                    'tld' => $row['tld'] ?? null,
                    'native' => $row['native'] ?? null,
                    'region' => $row['region'] ?? null,
                    'subregion' => $row['subregion'] ?? null,
                    'timezones' => $row['timezones'] ?? null,
                    'translations' => $row['translations'] ?? null,
                    'latitude' => $row['latitude'] ?? null,
                    'longitude' => $row['longitude'] ?? null,
                    'emoji' => $row['emoji'] ?? null,
                    'emojiU' => $row['emojiU'] ?? null,
                    'flag' => $row['flag'] ?? null,
                    'wikiDataId' => $row['wikiDataId'] ?? null,
                    'status' => $row['status'] ?? 1,
                    'created_by_id' => 3,
                    'created_at' => now(),
                ];
            })->toArray();

            // Insert the batch into the correct table
            DB::table('countries')->insertOrIgnore($data);
            
        });
    }

    /**
     * Define the chunk size for reading the file.
     *
     * @return int
     */
    public function chunkSize(): int
    {
        return 1000; // Adjust as needed
    }
}
