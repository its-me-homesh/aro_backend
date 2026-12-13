<?php

namespace App\Imports;

use App\Models\City;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
class CitiesImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    /**
     * Process the collection of rows.
     *
     * @param Collection $rows
     * @return void
     */
    public function collection(Collection $rows )
    {
        $batchSize = 500; // Adjust the batch size as needed

        $rows->chunk($batchSize)->each(function ($chunk, $index) {
            $data = $chunk->map(function ($row) {
                return [
                    'uuid'=> (string) Str::uuid(),
                    'id' => $row['id'] ?? null,
                    'name' => $row['name'],
                    'state_id' => $row['state_id'],
                    'state_code' => $row['state_code'],
                    'country_id' => $row['country_id'],
                    'country_code' => $row['country_code'],
                    'latitude' => $row['latitude'],
                    'longitude' => $row['longitude'],
                    'flag' => $row['flag'],
                    'wikiDataId' => $row['wikidataid'],
                    'status' => $row['status'],
                    'created_by_id'=>  3,
                    'created_at' => now(),
                ];
            })->toArray();
            DB::table('cities')->insert($data);
        });
    }

    /**
     * Define the chunk size for reading the file.
     *
     * @return int
     */
    public function chunkSize(): int
    {
        return 500; // Adjust the chunk size as needed
    }

    /**
     * Handle nullable fields.
     *
     * @param mixed $value
     * @return mixed
     */
    private function nullableField($value)
    {
        return $value === 'NULL' ? null : $value;
    }
}
