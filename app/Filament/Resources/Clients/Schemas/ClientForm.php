<?php

namespace App\Filament\Resources\Clients\Schemas;

use App\Filament\Resources\Contratti\ContrattoResource;
use App\Models\Client;
use App\Models\Contratto;
use App\Models\Emittente;
use App\Models\User;
use App\Services\Fic\PaymentMethods;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Anagrafica')
                    ->columns(2)
                    ->components([
                        TextInput::make('name')
                            ->label('Nome')
                            ->required()
                            ->helperText('Il nome usato negli elenchi di TrackFlow. Può essere quello commerciale.'),
                        TextInput::make('legal_name')
                            ->label('Ragione sociale')
                            ->maxLength(255)
                            ->helperText('Il nome scritto sulle fatture. Vuoto = si usa il nome qui accanto.'),
                        Select::make('entity_type')
                            ->label('Tipo soggetto')
                            ->options([
                                'company' => 'Azienda',
                                'person' => 'Privato / Persona fisica',
                            ])
                            ->default('company')
                            ->required(),
                        TextInput::make('asset_prefix')
                            ->label('Prefisso asset')
                            ->maxLength(8)
                            ->placeholder('Es. FED')
                            ->helperText('Usato nei codici asset (G8-FED-0001). Se vuoto, derivato dal nome.'),
                        FileUpload::make('logo')
                            ->image()
                            ->disk('public')
                            ->directory('client-logos')
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(2048),
                    ]),

                Section::make('Dati fiscali')
                    ->columns(2)
                    ->components([
                        TextInput::make('vat_number')
                            ->label('Partita IVA')
                            ->maxLength(32),
                        TextInput::make('tax_code')
                            ->label('Codice Fiscale')
                            ->maxLength(32),
                        TextInput::make('ei_code')
                            ->label('Codice destinatario (SDI)')
                            ->maxLength(16)
                            ->helperText('7 caratteri per privati, "0000000" per default'),
                        TextInput::make('certified_email')
                            ->label('PEC')
                            ->email()
                            ->maxLength(255),
                    ]),

                Section::make('Fatturazione')
                    ->columns(2)
                    ->components([
                        Select::make('emittente_id')
                            ->label('Emittente')
                            ->relationship('emittente', 'nome')
                            ->getOptionLabelFromRecordUsing(fn (Emittente $record): string => $record->nome.' · '.Emittente::canaleLabel($record->canale_invio))
                            ->default(fn (): int => Emittente::principale()->id)
                            ->required()
                            ->preload()
                            ->helperText('Chi fattura questo cliente. Lo strumento di invio è quello dell\'emittente: con Fatture in Cloud e Openapi la fattura parte da TrackFlow.'),
                        Placeholder::make('contratti')
                            ->label('Condizioni di fatturazione')
                            ->content(fn (?Client $record): HtmlString => self::contratti($record))
                            ->columnSpanFull(),

                        TextInput::make('vat_rate')
                            ->label('IVA (%)')
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->default(22)
                            ->required(),
                        TextInput::make('consulting_label')
                            ->label('Etichetta riga consulenza')
                            ->maxLength(255)
                            ->placeholder('Es. Consulenza digitale')
                            ->helperText('Titolo base delle righe consulenza in fattura e nei preventivi. Un contratto può averne una sua.'),
                        Select::make('ei_payment_method')
                            ->label('Modalità di pagamento (SDI)')
                            ->options(PaymentMethods::sdiOptions())
                            ->placeholder(fn (): string => 'Default: '.(PaymentMethods::sdiOptions()[config('services.fic.ei_payment_method')] ?? config('services.fic.ei_payment_method')))
                            ->helperText('Finisce nell\'XML della fattura elettronica. Vuoto = usa il default.'),
                        Select::make('payment_method_id')
                            ->label('Metodo di pagamento FIC')
                            ->options(fn (): array => PaymentMethods::ficOptions())
                            ->placeholder('Predefinito su Fatture in Cloud')
                            ->helperText(fn (): string => PaymentMethods::ficOptions() === []
                                ? 'Elenco non disponibile: TrackFlow non riesce a leggerlo da Fatture in Cloud (connessione assente o scaduta).'
                                : 'Stampa IBAN e istruzioni di pagamento sulla fattura. Vuoto = predefinito su FIC.'),

                        Repeater::make('userRates')
                            ->label('Tariffe per utente')
                            ->relationship()
                            ->columnSpanFull()
                            ->columns(2)
                            ->schema([
                                Select::make('user_id')
                                    ->label('Utente')
                                    ->relationship('user', 'name')
                                    ->getOptionLabelFromRecordUsing(fn (User $record): string => "{$record->name} — {$record->email}")
                                    ->searchable(['name', 'email'])
                                    ->preload()
                                    ->required(),
                                TextInput::make('hourly_rate')
                                    ->label('Tariffa (€/h)')
                                    ->numeric()
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->required(),
                            ])
                            ->addActionLabel('Aggiungi tariffa utente')
                            ->helperText('Solo se una persona ha una tariffa diversa da quella del contratto a ore.'),
                    ]),

                Section::make('Indirizzo')
                    ->columns(2)
                    ->components([
                        TextInput::make('address_street')
                            ->label('Indirizzo')
                            ->columnSpanFull(),
                        TextInput::make('address_postal_code')
                            ->label('CAP')
                            ->maxLength(16),
                        TextInput::make('address_city')
                            ->label('Città'),
                        TextInput::make('address_province')
                            ->label('Provincia')
                            ->maxLength(8),
                        TextInput::make('country')
                            ->label('Paese')
                            ->default('Italia'),
                        TextInput::make('country_iso')
                            ->label('Codice ISO paese')
                            ->maxLength(2)
                            ->default('IT'),
                    ]),

                Section::make('Contatti')
                    ->columns(2)
                    ->components([
                        TextInput::make('email')
                            ->label('Email')
                            ->maxLength(255)
                            ->helperText('Una o più email separate da virgola (come su Fatture in Cloud).')
                            ->rule(static fn (): \Closure => static function (string $attribute, mixed $value, \Closure $fail): void {
                                foreach (array_filter(array_map('trim', explode(',', (string) $value))) as $email) {
                                    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                                        $fail("«{$email}» non è un indirizzo email valido.");
                                    }
                                }
                            }),
                    ]),

                Section::make('Note')
                    ->components([
                        Textarea::make('notes')
                            ->label('')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * Le condizioni di fatturazione stanno nei contratti: qui solo l'elenco,
     * con il link per aprirli.
     */
    public static function contratti(?Client $client): HtmlString
    {
        if ($client === null || ! $client->exists) {
            return new HtmlString('Cadenza, tariffe e modello di fatturazione si impostano nei <strong>contratti</strong> del cliente (Controllo Finanziario → Contratti), dopo averlo salvato.');
        }

        $contratti = $client->contratti()->orderByDesc('starts_on')->get();

        if ($contratti->isEmpty()) {
            return new HtmlString('Nessun contratto: «Genera fattura» non può calcolare le righe. <a class="underline" href="'.e(ContrattoResource::getUrl('create')).'">Crea un contratto</a>, oppure fai la fattura a mano.');
        }

        $righe = $contratti->map(fn (Contratto $c): string => '<li><a class="underline" href="'.e(ContrattoResource::getUrl('edit', ['record' => $c])).'">'.e($c->title).'</a> · '
            .e($c->cadenceLabel()).($c->isActiveOn() ? '' : ' · concluso').'</li>')->implode('');

        return new HtmlString('<ul style="list-style:disc; padding-left:1.2rem">'.$righe.'</ul>');
    }
}
