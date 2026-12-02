<?php

namespace App\Filament\Resources\Contratti\Schemas;

use App\Models\Client;
use App\Models\Contratto;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ContrattoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Contratto')
                    ->columns(2)
                    ->components([
                        Select::make('client_id')
                            ->label('Cliente')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            // L'emittente di solito è quello del cliente: lo propone.
                            ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                                if ($state !== null && blank($get('emittente_id'))) {
                                    $set('emittente_id', Client::find($state)?->emittente_id);
                                }
                            }),
                        Select::make('emittente_id')
                            ->label('Emittente')
                            ->relationship('emittente', 'nome')
                            ->helperText('Chi emette le fatture di questo contratto.'),
                        TextInput::make('title')
                            ->label('Titolo')
                            ->helperText('Per esempio «Canone piattaforma di integrazione» o «Contratto quadro 2026».')
                            ->required()
                            ->columnSpanFull(),
                        DatePicker::make('signed_on')
                            ->label('Firmato il'),
                        DatePicker::make('starts_on')
                            ->label('Inizio')
                            ->required(),
                        DatePicker::make('ends_on')
                            ->label('Fine')
                            ->helperText('Vuota se il contratto è a tempo indeterminato.'),
                        Toggle::make('tacit_renewal')
                            ->label('Rinnovo tacito annuale')
                            ->helperText('Alla scadenza continua di anno in anno, salvo disdetta.')
                            ->inline(false),
                        TextInput::make('notice_days')
                            ->label('Preavviso di disdetta (giorni)')
                            ->numeric()
                            ->minValue(0),
                    ]),

                Section::make('Fatturazione')
                    ->description('Da qui TrackFlow ricava i periodi da fatturare. La mail di fine mese segnala quelli senza fattura.')
                    ->columns(3)
                    ->components([
                        Select::make('period_months')
                            ->label('Cadenza')
                            ->options(Contratto::periodOptions())
                            ->placeholder('Una tantum (nessun controllo)')
                            ->helperText('Vuota per un contratto senza fatture periodiche.'),
                        Select::make('billing_timing')
                            ->label('Fatturazione')
                            ->options(Contratto::timingOptions())
                            ->default(Client::TIMING_ARREARS)
                            ->required(),
                        TextInput::make('payment_days')
                            ->label('Pagamento a (giorni)')
                            ->numeric()
                            ->minValue(0),
                        Repeater::make('services')
                            ->label('Voci economiche')
                            ->schema([
                                TextInput::make('description')
                                    ->label('Descrizione')
                                    ->required()
                                    ->columnSpan(3),
                                Select::make('kind')
                                    ->label('Tipo')
                                    ->options(Contratto::kindOptions())
                                    ->required(),
                                TextInput::make('amount')
                                    ->label('Importo')
                                    ->helperText('Al netto dell\'IVA: per mese, ora, giornata o una tantum secondo il tipo.')
                                    ->numeric()
                                    ->prefix('EUR')
                                    ->step(0.01),
                            ])
                            ->columns(5)
                            ->defaultItems(0)
                            ->addActionLabel('Aggiungi voce')
                            ->columnSpanFull(),
                    ]),

                Section::make('Documento')
                    ->components([
                        FileUpload::make('signed_pdf_path')
                            ->label('PDF firmato')
                            ->disk(Contratto::DOCUMENTS_DISK)
                            ->directory('contratti')
                            ->visibility('private')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(20480),
                        Textarea::make('notes')
                            ->label('Note')
                            ->rows(3),
                    ]),
            ]);
    }
}
