<?php

namespace App\Imports;

use App\Models\State;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class StatesImport implements ToCollection, WithHeadingRow, WithChunkReading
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
                    'country_id' => $row['country_id'] ?? null,
                    'country_code' => $row['country_code'] ?? null,
                    'fips_code' => $row['fips_code'] ?? null,
                    'iso2' => $row['iso2'] ?? null,
                    'latitude' => $row['latitude'] ?? null,
                    'longitude' => $row['longitude'] ?? null,
                    'flag' => $row['flag'] ?? null,
                    'wikiDataId' => $row['wikiDataId'] ?? null,
                    'status' => $row['status'] ?? 1,
                    'created_by_id' => 3,
                    'created_at' => now(),
                ];
            })->toArray();

            // Insert into the correct table (states)
            DB::table('states')->insertOrIgnore($data);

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
