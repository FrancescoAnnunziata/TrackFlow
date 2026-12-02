<?php

namespace App\Filament\Resources\Contratti\Tables;

use App\Models\Contratto;
use App\Services\Contratti\ControlloFatturazione;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContrattiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('client.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('title')
                    ->label('Contratto')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('emittente.nome')
                    ->label('Emittente')
                    ->toggleable(),
                TextColumn::make('starts_on')
                    ->label('Inizio')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('ends_on')
                    ->label('Fine')
                    ->state(fn (Contratto $record): string => match (true) {
                        $record->ends_on === null => 'Indeterminato',
                        $record->tacit_renewal => $record->effectiveEndsOn()->format('d/m/Y').' (rinnovo tacito)',
                        default => $record->ends_on->format('d/m/Y'),
                    }),
                TextColumn::make('period_months')
                    ->label('Cadenza')
                    ->state(fn (Contratto $record): string => $record->cadenceLabel()),
                TextColumn::make('fatturazione')
                    ->label('Fatturazione')
                    ->badge()
                    ->state(function (Contratto $record): string {
                        $label = app(ControlloFatturazione::class)->etichetta($record);
                        $niente = $label === 'In regola' || ! $record->isRecurring();

                        // Un contratto finito senza niente in sospeso non ha più uno stato da seguire.
                        return ! $record->isActiveOn() && $niente ? 'Concluso' : $label;
                    })
                    ->color(fn (string $state): string => match (true) {
                        str_starts_with($state, 'Da fatturare') => 'danger',
                        str_starts_with($state, 'In bozza') => 'warning',
                        $state === 'In regola' => 'success',
                        default => 'gray',
                    })
                    ->wrap(),
            ])
            ->filters([
                Filter::make('da_fatturare')
                    ->label('Solo da fatturare')
                    ->query(fn (Builder $query): Builder => $query->whereKey(app(ControlloFatturazione::class)->idDaFatturare())),
                Filter::make('in_corso')
                    ->label('Solo in corso')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->activeOn()),
                SelectFilter::make('client_id')
                    ->label('Cliente')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->defaultSort('starts_on', 'desc')
            ->recordActions([
                self::downloadPdfAction(),
                EditAction::make(),
            ]);
    }

    public static function downloadPdfAction(): Action
    {
        return Action::make('downloadPdf')
            ->label('PDF firmato')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->visible(fn (Contratto $record): bool => filled($record->signed_pdf_path))
            ->action(fn (Contratto $record): StreamedResponse => Storage::disk(Contratto::DOCUMENTS_DISK)
                ->download($record->signed_pdf_path, $record->signedPdfFileName()));
    }
}
