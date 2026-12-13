<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Console\Commands\FetchListingsThroughXML;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Artisan::command('xml:fetch-listings-through-xml', function () {
//     $fetchListingXML = new FetchListingsThroughXML();
//     $fetchListingXML->handle();
// })->purpose('Fetch Listings Through XML')->hourly()->timezone('Asia/Dubai');

