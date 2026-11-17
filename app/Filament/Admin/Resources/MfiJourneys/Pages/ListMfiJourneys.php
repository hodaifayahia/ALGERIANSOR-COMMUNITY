<?php

namespace App\Filament\Admin\Resources\MfiJourneys\Pages;

use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use Filament\Resources\Pages\ListRecords;

/**
 * The MFI journeys of the committee (Phase 7 contract §8.2).
 */
class ListMfiJourneys extends ListRecords
{
    protected static string $resource = MfiJourneyResource::class;
}
