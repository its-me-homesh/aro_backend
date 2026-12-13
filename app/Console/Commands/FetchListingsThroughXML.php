<?php

namespace App\Console\Commands;

use App\Jobs\FetchAndProcessListingsThroughBayutXML;
use App\Jobs\FetchAndProcessListingsThroughPFXML;
use App\Models\Entity;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class FetchListingsThroughXML extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'xml:fetch-listings-through-xml';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $entities = Entity::where('fetch_listings_through_xml', true)->get();
        foreach ($entities as $entity) {
            if (!empty($entity->fetch_listings_url) && $entity->fetch_listings_url != 0) {
                if (Str::contains($entity->fetch_listings_url, 'bayut')){
                    FetchAndProcessListingsThroughBayutXML::dispatch($entity);
                }elseif (Str::contains($entity->fetch_listings_url, 'property-finder')){
                    FetchAndProcessListingsThroughPFXML::dispatch($entity);
                }
            }
        }
    }
}
