<?php

namespace App\Filament\Resources\Quotes\Schemas;

use App\Models\Quote;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class QuoteInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Intestazione')
                    ->columns(2)
                    ->components([
                        TextEntry::make('number')->label('Numero'),
                        TextEntry::make('issue_date')->label('Data')->date(),
                        TextEntry::make('client.name')->label('Cliente'),
                        TextEntry::make('emittente.nome')
                            ->label('Intestazione')
                            ->state(fn (Quote $record): string => $record->emittente?->nome ?? '—'),
                        TextEntry::make('status')
                            ->label('Stato')
                            ->formatStateUsing(fn (string $state): string => QuoteForm::statusOptions()[$state] ?? $state)
                            ->badge()
                            ->color(fn (string $state): string => QuoteForm::statusColor($state)),
                    ]),

                Section::make('Intervento e stima')
                    ->columns(2)
                    ->components([
                        TextEntry::make('description')
                            ->label('Descrizione intervento')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('estimated_hours')->label('Ore stimate')->suffix(' h'),
                        TextEntry::make('hourly_rate')->label('Tariffa oraria')->money('EUR'),
                        TextEntry::make('vat_rate')->label('IVA')->suffix('%'),
                    ]),

                Section::make('Totali')
                    ->columns(3)
                    ->components([
                        TextEntry::make('taxable_amount')
                            ->label('Imponibile')
                            ->state(fn (Quote $record): float => $record->taxableAmount())
                            ->money('EUR'),
                        TextEntry::make('vat_amount')
                            ->label('IVA')
                            ->state(fn (Quote $record): float => $record->vatAmount())
                            ->money('EUR'),
                        TextEntry::make('total')
                            ->label('Totale')
                            ->state(fn (Quote $record): float => $record->total())
                            ->money('EUR')
                            ->weight('bold'),
                    ]),

                Section::make('Invio')
                    ->columns(3)
                    ->visible(fn (Quote $record): bool => $record->sent_at !== null)
                    ->components([
                        TextEntry::make('sent_at')->label('Inviato il')->dateTime()->placeholder('—'),
                        TextEntry::make('reminders_sent')
                            ->label('Solleciti inviati')
                            ->state(fn (Quote $record): string => $record->reminders_sent.' / 2'),
                        TextEntry::make('document_viewed_at')
                            ->label('Documento aperto il')
                            ->dateTime()
                            ->placeholder('mai aperto'),
                    ]),

                Section::make('Firma di accettazione')
                    ->columns(2)
                    ->visible(fn (Quote $record): bool => $record->isSigned())
                    ->components([
                        TextEntry::make('signer_name')
                            ->label('Firmato da')
                            ->formatStateUsing(fn (?string $state, Quote $record): string => trim(
                                (string) $state.($record->signer_role ? " — {$record->signer_role}" : '')
                            ))
                            ->placeholder('—'),
                        TextEntry::make('accepted_at')->label('Firmato il')->dateTime()->placeholder('—'),
                        // La firma è un PNG su disco privato: la mostriamo inline
                        // come data URI, senza esporre il file.
                        ImageEntry::make('signature_path')
                            ->label('Firma')
                            ->state(fn (Quote $record): ?string => $record->signatureDataUri())
                            ->extraImgAttributes(['style' => 'max-height: 90px; background: #fff;'])
                            ->columnSpanFull(),
                        TextEntry::make('signature_ip')
                            ->label('Tracciatura')
                            ->state(fn (Quote $record): string => trim(
                                'IP '.($record->signature_ip ?: 'n/d')
                                .($record->signature_user_agent ? ' — '.$record->signature_user_agent : '')
                            ))
                            ->columnSpanFull()
                            ->size('xs')
                            ->color('gray'),
                    ]),

                // Accettazione arrivata fuori da TrackFlow e messa a mano da un
                // admin: si vede chi ha autorizzato, come, e chi l'ha registrata,
                // perché non la si scambi per una firma del cliente.
                Section::make('Accettazione registrata')
                    ->columns(2)
                    ->visible(fn (Quote $record): bool => $record->acceptanceWasRecorded())
                    ->components([
                        TextEntry::make('acceptance_method')
                            ->label('Come è arrivata')
                            ->state(fn (Quote $record): ?string => $record->acceptanceMethodLabel())
                            ->placeholder('—'),
                        TextEntry::make('acceptance_author')
                            ->label('Autorizzata da')
                            ->formatStateUsing(fn (?string $state, Quote $record): string => trim(
                                (string) $state.($record->acceptance_author_role ? " — {$record->acceptance_author_role}" : '')
                            ))
                            ->placeholder('—'),
                        TextEntry::make('acceptance_note')
                            ->label('Nota')
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('acceptance_evidence_path')
                            ->label('Prova allegata')
                            ->state(fn (Quote $record): string => $record->acceptance_evidence_path
                                ? 'Apri il documento conservato'
                                : 'nessuna prova allegata')
                            ->url(fn (Quote $record): ?string => $record->acceptance_evidence_path
                                ? route('quote.evidence', $record)
                                : null)
                            ->openUrlInNewTab()
                            ->color(fn (Quote $record): string => $record->acceptance_evidence_path ? 'primary' : 'gray'),
                        // Cliccabile quando c'è: è qui che si viene a cercarla
                        // mesi dopo, e un badge e basta lasciava credere che
                        // il file fosse entrato e non uscisse più.
                        TextEntry::make('signed_copy_path')
                            ->label('Copia firmata su carta')
                            ->state(fn (Quote $record): string => $record->hasSignedCopy()
                                ? 'Caricata — scaricala'
                                : 'DA FORMALIZZARE: manca il documento firmato')
                            ->badge()
                            ->url(fn (Quote $record): ?string => $record->hasSignedCopy()
                                ? route('quote.pdf', $record)
                                : null)
                            ->openUrlInNewTab()
                            ->color(fn (Quote $record): string => $record->hasSignedCopy() ? 'success' : 'warning'),
                        TextEntry::make('acceptanceRecordedBy.name')
                            ->label('Registrata in TrackFlow da')
                            ->formatStateUsing(fn (?string $state, Quote $record): string => trim(
                                (string) $state.($record->acceptance_recorded_at
                                    ? ' il '.$record->acceptance_recorded_at->format('d/m/Y H:i')
                                    : '')
                            ))
                            ->placeholder('—')
                            ->columnSpanFull()
                            ->size('xs')
                            ->color('gray'),
                    ]),

                Section::make('Approvazione')
                    ->columns(2)
                    ->visible(fn (Quote $record): bool => in_array($record->status, [Quote::STATUS_ACCEPTED, Quote::STATUS_INVOICED], true))
                    ->components([
                        // Chi ha accettato: il referente che ha firmato online,
                        // oppure il nome registrato a mano quando la firma non c'è.
                        TextEntry::make('acceptedBy.name')
                            ->label('Accettato da')
                            ->state(fn (Quote $record): ?string => $record->acceptedBy?->name ?? $record->acceptance_author)
                            ->placeholder('—'),
                        TextEntry::make('accepted_at')->label('Accettato il')->dateTime()->placeholder('—'),
                        TextEntry::make('completed_at')
                            ->label('Lavoro completato il')
                            ->date('d/m/Y')
                            ->placeholder('Non ancora: «Segna come completato» quando il lavoro è finito'),
                        TextEntry::make('invoice.number')
                            ->label('Fattura generata')
                            ->placeholder('—'),
                    ]),

                Section::make('Rifiuto')
                    ->columns(2)
                    ->visible(fn (Quote $record): bool => $record->status === Quote::STATUS_REJECTED)
                    ->components([
                        TextEntry::make('rejected_at')->label('Rifiutato il')->dateTime()->placeholder('—'),
                        TextEntry::make('rejection_reason')
                            ->label('Motivo')
                            ->placeholder('nessun motivo indicato')
                            ->columnSpanFull(),
                    ]),

                Section::make('Note')
                    ->components([
                        TextEntry::make('notes')->label('')->placeholder('—'),
                    ]),
            ]);
    }
}
