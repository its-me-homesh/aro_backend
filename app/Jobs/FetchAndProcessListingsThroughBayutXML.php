<?php

namespace App\Jobs;

use App\Models\Entity;
use App\Models\ImportLog;
use App\Models\Listing;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FetchAndProcessListingsThroughBayutXML implements ShouldQueue
{
    use Queueable;


    /**
     * Create a new job instance.
     */
    public function __construct(public Entity $entity)
    {
    }

    private function simpleXmlToArray($item): array
    {
        try {
            $result = [];
            foreach ($item as $key => $value) {
                if ($value instanceof \SimpleXMLElement) {
                    if ($value->count() > 0) {
                        $valueArray = $this->simpleXmlToArray($value);
                    } else {
                        $valueArray = trim((string)$value);
                    }
                } elseif (is_array($value)) {
                    $valueArray = $this->simpleXmlToArray($value);
                } else {
                    $valueArray = trim((string)$value);
                }

                if (isset($result[$key])) {
                    if (!is_array($result[$key]) || !array_is_list($result[$key])) {
                        $result[$key] = [$result[$key]];
                    }
                    $result[$key][] = $valueArray;
                } else {
                    if (in_array($key, ['Feature', 'Image', 'Portal'])) {
                        $result[$key] = [$valueArray];
                    } else {
                        $result[$key] = $valueArray;
                    }
                }
            }
            return $result;
        }catch (\Exception $exception){
            Log::error('Failed to convert bayut xml to array for entity ' . $this->entity->name . ', with error: ' . $exception->getMessage());
            return [];
        }
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $entity = $this->entity;
        Log::info('fetching listings from bayut for entity: ' . $entity->name);
        try {
            $response = Http::get($entity->fetch_listings_url);

            $xmlString = $response->body();
            $xml = simplexml_load_string($xmlString);

            $importLog = ImportLog::create([
                'entity_id' => $entity->id,
                'url' => $entity->fetch_listings_url,
                'model' => Listing::class,
                'total' => 0,
                'processed' => 0,
                'failed' => 0,
                'skipped' => 0,
                'created' => 0,
                'updated' => 0,
                'deleted' => 0,
                'last_updated_at' => now(),
                'last_run_at' => now(),
            ]);

            $referenceNumbers = [];
            $jobs = [];

            foreach ($xml as $item) {
                $isOffPlan = trim((string)$item->Off_Plan) == 'Yes';
                $importLog->increment('total');
                if (!$isOffPlan) {
                    $importLog->increment('skipped');
                    continue;
                }
                $referenceNumbers[] = (string)$item->Property_Ref_No;
                $item = $this->simpleXmlToArray($item);
                $jobs[] = new ProcessBayutListingXML(
                    $item,
                    $entity->id,
                    $importLog->id
                );
            }

            Bus::batch($jobs)
                ->then(function (Batch $batch) use ($referenceNumbers, $importLog, $entity) {
                    $deleted = Listing::whereNotIn('old_crm_ref_number', $referenceNumbers)
                        ->whereNotNull('old_crm_ref_number')
                        ->where('entity_id', $entity->id)
                        ->update(['status' => 'Unpublished']);

                    $importLog->update([
                        'deleted' => $deleted,
                    ]);
                })
                ->catch(function (Batch $batch, \Throwable $e) use ($entity) {
                    Log::error('Batch failed for Bayut import for entity: ' . $entity->name . ' with error: ' . $e->getMessage());
                })
                ->finally(function (Batch $batch) use ($entity){
                    Log::info('listings from bayut processed successfully for entity: ' . $entity->name);
                })
                ->dispatch();
        } catch (\Exception $exception) {
            Log::error('An error occurred while processing listings from bayut for entity: ' . $this->entity->name . ', ' . $exception->getMessage());
        }
    }
}
