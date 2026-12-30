<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Models\Client;
use App\Models\Emittente;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ClientInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Anagrafica')
                    ->columns(2)
                    ->components([
                        TextEntry::make('name')->label('Nome'),
                        TextEntry::make('legal_name')->label('Ragione sociale')->placeholder('Uguale al nome'),
                        TextEntry::make('entity_type')
                            ->label('Tipo soggetto')
                            ->formatStateUsing(fn (?string $state): string => $state === 'person' ? 'Privato / Persona fisica' : 'Azienda'),
                        ImageEntry::make('logo')
                            ->label('Logo')
                            ->disk('public')
                            ->circular()
                            ->visible(fn (Client $record): bool => filled($record->logo)),
                        TextEntry::make('asset_prefix')->label('Prefisso asset')->placeholder('—'),
                    ]),

                Section::make('Dati fiscali')
                    ->columns(2)
                    ->components([
                        TextEntry::make('vat_number')->label('Partita IVA')->placeholder('—'),
                        TextEntry::make('tax_code')->label('Codice Fiscale')->placeholder('—'),
                        TextEntry::make('ei_code')->label('Codice destinatario (SDI)')->placeholder('—'),
                        TextEntry::make('certified_email')->label('PEC')->placeholder('—'),
                    ]),

                Section::make('Fatturazione')
                    ->columns(2)
                    ->components([
                        TextEntry::make('emittente.nome')
                            ->label('Emittente')
                            ->badge()
                            ->color(fn (Client $record): string => $record->emittente?->principale ? 'success' : 'gray'),
                        TextEntry::make('emittente.canale_invio')
                            ->label('Canale di invio')
                            ->formatStateUsing(fn (?string $state): string => Emittente::canaleLabel($state)),
                        TextEntry::make('contratti')
                            ->label('Condizioni di fatturazione')
                            ->state(fn (Client $record): HtmlString => ClientForm::contratti($record))
                            ->html()
                            ->columnSpanFull(),
                        TextEntry::make('vat_rate')->label('IVA')->suffix('%'),
                    ]),

                Section::make('Tariffe per utente')
                    ->visible(fn (Client $record): bool => $record->userRates->isNotEmpty())
                    ->components([
                        RepeatableEntry::make('userRates')
                            ->label('')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('user.name')->label('Utente'),
                                TextEntry::make('hourly_rate')->label('Tariffa (€/h)')->money('EUR'),
                            ]),
                    ]),

                Section::make('Indirizzo')
                    ->columns(2)
                    ->components([
                        TextEntry::make('address_street')->label('Indirizzo')->placeholder('—'),
                        TextEntry::make('address_postal_code')->label('CAP')->placeholder('—'),
                        TextEntry::make('address_city')->label('Città')->placeholder('—'),
                        TextEntry::make('address_province')->label('Provincia')->placeholder('—'),
                    ]),

                Section::make('Contatti')
                    ->components([
                        TextEntry::make('email')->label('Email')->placeholder('—')->columnSpanFull(),
                    ]),

                Section::make('Note')
                    ->components([
                        TextEntry::make('notes')->label('')->placeholder('—')->columnSpanFull(),
                    ]),
            ]);
    }
}
