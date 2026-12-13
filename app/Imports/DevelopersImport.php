<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Model\Developer;

class DevelopersImport implements ToCollection, WithHeadingRow, WithChunkReading
{
    public function collection(Collection $rows)
    {
        $batchSize = 1000; // Adjust the batch size as needed

        $rows->chunk($batchSize)->each(function ($chunk, $index) {
            $data = $chunk->map(function ($row) {
                $cleanedRow = collect($row)->map(function ($value) {
                    return is_string($value) ? trim($value, "'\"") : $value;
                });
               
                return [
                    'uuid'=> (string) Str::uuid(),
                    'id' => $cleanedRow['id'] ?? null,
                    'name' => $cleanedRow['name'] ?? null,
                    'slug' => $cleanedRow['slug'] ?? null,
                    'full_name' => $cleanedRow['slug'] ?? null,
                    'address' => $cleanedRow['address'] ?? null,
                    'address_line_1' => $cleanedRow['address_line_1']?? null,
                    'address_line_2' => $cleanedRow['address_line_2']?? null,
                    'contact_no' => $cleanedRow['contact_no'] ?? null,
                    'contact_email' => $cleanedRow['contact_email'] ?? null,
                    'status' => $cleanedRow['status'] ?? null,
                    'description' => $cleanedRow['description'] ?? null,
                    'color_code' => $cleanedRow['color_code'] ?? null,
                    'badge' => $cleanedRow['badge'] ?? null,
                    'icon' => $cleanedRow['icon'] ?? null,
                    'image_path' => $cleanedRow['image_path'],
                    'banner_image_path' => $cleanedRow['banner_image_path'],
                    //'display_order'=> $cleanedRow['display_order'],
                    // 'meta' => json_encode($row['meta']) ?? null,
                    // 'trn_number' => $row['trn_number']?? null,
                    //'active' => $row['active'] ?? null,
                    //'po_box' => $row['po_box'] ?? null,
                    //'state_id' => $row['state_id'] ?? null,
                    //'country_id' => $row['country_id'] ?? null,
                    'main_developer' => $row['main_developer'] ?? null,
                    'deleted_at' => $row['deleted_at'] ?  now() : null,
                    'created_by_id' => 1,
                    'created_at' => now(),
                ];
            })->toArray();

            // Insert the batch into the correct table
            DB::table('developers')->insertOrIgnore($data);
            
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
