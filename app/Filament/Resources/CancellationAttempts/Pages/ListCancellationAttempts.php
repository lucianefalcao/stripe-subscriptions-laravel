<?php

namespace App\Filament\Resources\CancellationAttempts\Pages;

use App\Filament\Resources\CancellationAttempts\CancellationAttemptResource;
use Filament\Resources\Pages\ListRecords;

class ListCancellationAttempts extends ListRecords
{
    protected static string $resource = CancellationAttemptResource::class;
}
