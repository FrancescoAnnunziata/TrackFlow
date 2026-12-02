<?php

namespace App\Filament\Resources\Contratti;

use App\Filament\Resources\Contratti\Pages\CreateContratto;
use App\Filament\Resources\Contratti\Pages\EditContratto;
use App\Filament\Resources\Contratti\Pages\ListContratti;
use App\Filament\Resources\Contratti\Schemas\ContrattoForm;
use App\Filament\Resources\Contratti\Tables\ContrattiTable;
use App\Models\Contratto;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Contratti con i clienti: durata, cadenza di fatturazione, voci economiche e
 * PDF firmato. Da qui il controllo mensile capisce quali fatture mancano
 * (App\Services\Contratti\ControlloFatturazione).
 */
class ContrattoResource extends Resource
{
    protected static ?string $model = Contratto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Controllo Finanziario';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $modelLabel = 'Contratto';

    protected static ?string $pluralModelLabel = 'Contratti';

    protected static ?string $slug = 'contratti';

    public static function form(Schema $schema): Schema
    {
        return ContrattoForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContrattiTable::configure($table);
    }

    public static function canViewAny(): bool
    {
        return auth()->user()->canManageFinance();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContratti::route('/'),
            'create' => CreateContratto::route('/create'),
            'edit' => EditContratto::route('/{record}/edit'),
        ];
    }
}
