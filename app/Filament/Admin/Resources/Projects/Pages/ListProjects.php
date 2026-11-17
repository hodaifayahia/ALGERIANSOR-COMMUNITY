<?php

namespace App\Filament\Admin\Resources\Projects\Pages;

use App\Filament\Admin\Resources\Projects\ProjectResource;
use Filament\Resources\Pages\ListRecords;

/**
 * The SRFP projects of the committee (Phase 7 contract §8.2). Owner: p7-srfp (core stub).
 */
class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;
}
