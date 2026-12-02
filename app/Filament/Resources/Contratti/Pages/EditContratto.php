<?php

namespace App\Filament\Resources\Contratti\Pages;

use App\Filament\Resources\Contratti\ContrattoResource;
use App\Filament\Resources\Contratti\Tables\ContrattiTable;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContratto extends EditRecord
{
    protected static string $resource = ContrattoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ContrattiTable::downloadPdfAction(),
            DeleteAction::make(),
        ];
    }
}
