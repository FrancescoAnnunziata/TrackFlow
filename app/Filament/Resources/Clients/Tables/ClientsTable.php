<?php

namespace App\Filament\Resources\Clients\Tables;

use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\Client;
use App\Services\Billing\BillingException;
use App\Services\Billing\InvoiceBuilder;
use App\Services\Billing\RiepilogoGenerazione;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class ClientsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                ImageColumn::make('logo')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('generateInvoice')
                    ->label('Genera fattura')
                    ->icon(Heroicon::OutlinedDocumentPlus)
                    ->color('primary')
                    // Visibile per tutti i clienti (solo admin): la bozza si genera
                    // dal motore a prescindere dal provider. L'invio automatico a
                    // Fatture in Cloud resta un'altra cosa (solo per i clienti FIC);
                    // la bozza si genera qui per tutti gli emittenti, poi ognuno usa il suo canale.
                    ->visible(fn (Client $record): bool => auth()->user()->canManageFinance())
                    ->modalHeading('Genera fattura del periodo')
                    ->modalSubmitActionLabel('Genera')
                    ->schema([
                        DatePicker::make('period_start')
                            ->label('Inizio periodo')
                            ->native(false)
                            ->displayFormat('m/Y')
                            ->default(now()->startOfMonth())
                            ->required()
                            ->live(onBlur: true)
                            ->helperText('Primo mese del periodo da fatturare. Righe e durata seguono i contratti del cliente.'),
                        Placeholder::make('riepilogo')
                            ->hiddenLabel()
                            ->content(fn (Client $record, Get $get): HtmlString => app(RiepilogoGenerazione::class)
                                ->html($record->id, $get('period_start'))),
                    ])
                    ->action(function (Client $record, array $data) {
                        try {
                            $invoice = app(InvoiceBuilder::class)->build($record, Carbon::parse($data['period_start']));
                        } catch (BillingException $e) {
                            Notification::make()->danger()->title('Fattura non generata')->body($e->getMessage())->persistent()->send();

                            return null;
                        }

                        Notification::make()
                            ->success()
                            ->title('Bozza fattura generata')
                            ->body('Bozza creata. Controllala, poi emettila con il pulsante di invio della fattura (Fatture in Cloud o SdI, secondo l\'emittente).')
                            ->send();

                        return redirect(InvoiceResource::getUrl('edit', ['record' => $invoice]));
                    }),
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
