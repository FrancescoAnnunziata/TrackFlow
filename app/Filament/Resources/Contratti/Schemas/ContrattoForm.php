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
                            ->live()
                            ->helperText('Vuota per un contratto senza fatture periodiche.'),
                        Select::make('billing_timing')
                            ->label('Fatturazione')
                            ->options(Contratto::timingOptions())
                            ->default(Client::TIMING_ARREARS)
                            ->live()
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

                Section::make('Calcolo della fattura')
                    ->description('Come «Genera fattura» calcola le righe di questo contratto. Serve solo ai contratti con una cadenza.')
                    ->columns(2)
                    ->visible(fn (Get $get): bool => filled($get('period_months')))
                    ->components([
                        Select::make('billing_model')
                            ->label('Modello')
                            ->options(Contratto::modelOptions())
                            ->default(Client::MODEL_FORFAIT)
                            ->requiredWith('period_months')
                            ->live(),
                        TextInput::make('consulting_label')
                            ->label('Etichetta delle righe')
                            ->placeholder('Es. Canone di manutenzione')
                            ->helperText('Titolo delle righe in fattura. Vuoto: quello del cliente, altrimenti «Consulenza».'),
                        Toggle::make('reconcile_previous_period')
                            ->label('Conguaglia il periodo precedente')
                            ->helperText('Anticipato a ore: aggiunge le ore oltre il minimo del periodo scorso, e le spese arrivano da quel periodo.')
                            ->visible(fn (Get $get): bool => $get('billing_timing') === Client::TIMING_ADVANCE && $get('billing_model') === Client::MODEL_HOURLY)
                            ->inline(false),
                        TextInput::make('forfait_amount')
                            ->label('Importo forfait (€/mese)')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_FORFAIT)
                            ->helperText('Riga unica. Per dividerlo in più righe usa «Righe forfait».'),
                        Repeater::make('forfait_lines')
                            ->label('Righe forfait (dettaglio)')
                            ->helperText('Se compilate, il forfait si divide in queste righe (importi mensili) e l\'importo unico viene ignorato.')
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_FORFAIT)
                            ->columnSpanFull()
                            ->columns(2)
                            ->schema([
                                TextInput::make('name')->label('Descrizione')->required(),
                                TextInput::make('amount')->label('Importo mensile (€)')->numeric()->minValue(0)->step(0.01)->required(),
                            ])
                            ->defaultItems(0)
                            ->addActionLabel('Aggiungi riga forfait'),
                        TextInput::make('default_hourly_rate')
                            ->label('Tariffa oraria (€/h)')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_HOURLY)
                            ->helperText('Vale per chi non ha una tariffa specifica sulla scheda cliente.'),
                        TextInput::make('minimum_hours_per_month')
                            ->label('Minimo ore garantite al mese')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.5)
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_HOURLY),
                        TextInput::make('daily_rate')
                            ->label('Tariffa giornaliera (€/gg)')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01)
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_DAILY),
                        TextInput::make('hours_per_day')
                            ->label('Ore per giornata')
                            ->numeric()
                            ->minValue(1)
                            ->step(0.5)
                            ->default(8)
                            ->visible(fn (Get $get): bool => $get('billing_model') === Client::MODEL_DAILY)
                            ->helperText('Giornate fatturate = ore registrate ÷ questo valore, arrotondate per eccesso.'),
                        TextInput::make('monthly_extra_amount')
                            ->label('Extra fisso (€/mese)')
                            ->numeric()
                            ->minValue(0)
                            ->step(0.01),
                        TextInput::make('monthly_extra_label')
                            ->label('Nome della voce extra')
                            ->placeholder('Es. Canone gestione'),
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
