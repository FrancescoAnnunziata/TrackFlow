<?php

namespace App\Filament\Resources\Contratti\Pages;

use App\Filament\Resources\Contratti\ContrattoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListContratti extends ListRecords
{
    protected static string $resource = ContrattoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
