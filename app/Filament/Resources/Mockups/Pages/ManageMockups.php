<?php

namespace App\Filament\Resources\Mockups\Pages;

use App\Filament\Resources\Mockups\MockupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMockups extends ManageRecords
{
    protected static string $resource = MockupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
