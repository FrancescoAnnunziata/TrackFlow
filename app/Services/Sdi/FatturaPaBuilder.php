<?php

namespace App\Services\Sdi;

use App\Models\Client;
use App\Models\Emittente;
use App\Models\Invoice;
use App\Models\InvoiceItem;

/**
 * Prepara i dati della fattura nella struttura FatturaPA (nomi dei campi in
 * snake_case, nell'ordine dello schema); FatturaPaXml li trasforma nell'XML
 * che va allo SdI. Copre fattura (TD01) e nota di credito
 * (TD04), regime forfettario (RF19) e ordinario (RF01), clienti italiani,
 * privati ed esteri.
 *
 * Regole fiscali applicate:
 * - RF19: tutte le righe a IVA 0 con natura N2.2 (non soggette, art. 1 c.
 *   54-89 L. 190/2014); per un cliente estero N2.1 (art. 7-ter DPR 633/72).
 * - RF01: le righe standard all'aliquota della fattura; con aliquota 0 serve
 *   un cliente estero (N2.1), altrimenti la natura non è determinabile.
 * - Rimborsi art. 15: aliquota 0, natura N1, fuori dalla base imponibile.
 * - Bollo virtuale da 2 € se gli importi senza IVA superano 77,47 €. Non si
 *   addebita al cliente: si dichiara nel documento.
 */
class FatturaPaBuilder
{
    public const DICITURA_FORFETTARIO = 'Operazione effettuata ai sensi dell\'art. 1, commi da 54 a 89, della Legge n. 190/2014 - Regime forfettario: operazione in franchigia IVA e non soggetta a ritenuta d\'acconto.';

    /**
     * @return array<string, mixed>
     */
    public function build(Invoice $invoice, ?string $numero = null): array
    {
        $invoice->loadMissing(['items', 'client', 'emittente', 'relatedInvoice']);

        $emittente = $invoice->emittente;
        $client = $invoice->client;
        if ($emittente === null || $client === null) {
            throw new SdiException('La fattura non ha cliente o emittente.');
        }
        if ($invoice->items->isEmpty()) {
            throw new SdiException('La fattura non ha righe: generale prima di inviarla.');
        }

        $mancanti = array_merge($this->mancantiEmittente($emittente), $this->mancantiCliente($client));
        if ($mancanti !== []) {
            throw new SdiException('Mancano dati per la fattura elettronica: '.implode(', ', $mancanti).'.');
        }

        $regime = $invoice->regime_fiscale ?: $emittente->regimeNel($invoice->issue_date->year);
        $estero = $this->isEstero($client);
        $numero ??= (string) $invoice->number;

        $linee = [];
        $riepilogo = [];
        foreach ($invoice->items as $i => $item) {
            [$aliquota, $natura, $norma] = $this->trattamentoIva($invoice, $item, $regime, $estero);
            $totale = $item->lineTotal();

            $linee[] = array_filter([
                'numero_linea' => $i + 1,
                'descrizione' => $this->descrizione($item),
                'quantita' => $this->importo((float) $item->qty),
                'unita_misura' => filled($item->measure) ? (string) $item->measure : null,
                'prezzo_unitario' => $this->importo((float) $item->net_price),
                'prezzo_totale' => $this->importo($totale),
                'aliquota_iva' => $this->importo($aliquota),
                'natura' => $natura,
            ], fn ($v) => $v !== null);

            $chiave = $aliquota.'|'.$natura;
            $riepilogo[$chiave] ??= ['aliquota' => $aliquota, 'natura' => $natura, 'norma' => $norma, 'imponibile' => 0.0];
            $riepilogo[$chiave]['imponibile'] += $totale;
        }

        $datiRiepilogo = [];
        $esente = 0.0;
        $totaleDocumento = 0.0;
        foreach ($riepilogo as $r) {
            $imposta = round($r['imponibile'] * $r['aliquota'] / 100, 2);
            $totaleDocumento += $r['imponibile'] + $imposta;
            if ($r['natura'] !== null) {
                $esente += $r['imponibile'];
            }
            $datiRiepilogo[] = array_filter([
                'aliquota_iva' => $this->importo($r['aliquota']),
                'natura' => $r['natura'],
                'imponibile_importo' => $this->importo($r['imponibile']),
                'imposta' => $this->importo($imposta),
                'esigibilita_iva' => $r['natura'] === null ? 'I' : null,
                'riferimento_normativo' => $r['norma'],
            ], fn ($v) => $v !== null);
        }

        $documento = array_filter([
            'tipo_documento' => $invoice->isCreditNote() ? 'TD04' : 'TD01',
            'divisa' => 'EUR',
            'data' => $invoice->issue_date->toDateString(),
            'numero' => $numero,
            'dati_bollo' => $esente > (float) config('services.openapi_sdi.soglia_bollo', 77.47)
                ? ['bollo_virtuale' => 'SI', 'importo_bollo' => (string) config('services.openapi_sdi.importo_bollo', '2.00')]
                : null,
            'importo_totale_documento' => $this->importo($totaleDocumento),
            'causale' => $this->causale($invoice, $emittente, $regime),
        ], fn ($v) => $v !== null && $v !== []);

        $datiGenerali = ['dati_generali_documento' => $documento];
        if ($invoice->isCreditNote() && $invoice->relatedInvoice !== null) {
            $datiGenerali['dati_fatture_collegate'] = [array_filter([
                'id_documento' => (string) $invoice->relatedInvoice->number,
                'data' => $invoice->relatedInvoice->issue_date?->toDateString(),
            ])];
        }

        $body = [
            'dati_generali' => $datiGenerali,
            'dati_beni_servizi' => [
                'dettaglio_linee' => $linee,
                'dati_riepilogo' => $datiRiepilogo,
            ],
        ];

        if (! $invoice->isCreditNote()) {
            $body['dati_pagamento'] = [[
                'condizioni_pagamento' => 'TP02',
                'dettaglio_pagamento' => [array_filter([
                    'beneficiario' => $emittente->nome,
                    'modalita_pagamento' => $invoice->eiPaymentMethod(),
                    'importo_pagamento' => $this->importo($totaleDocumento),
                    'iban' => filled($emittente->iban) ? str_replace(' ', '', (string) $emittente->iban) : null,
                ])],
            ]];
        }

        return [
            'fattura_elettronica_header' => [
                'dati_trasmissione' => $this->datiTrasmissione($client, $estero),
                'cedente_prestatore' => $this->cedente($emittente, $regime),
                'cessionario_committente' => $this->cessionario($client, $estero),
            ],
            'fattura_elettronica_body' => [$body],
        ];
    }

    /**
     * @return array{0: float, 1: ?string, 2: ?string}
     */
    private function trattamentoIva(Invoice $invoice, InvoiceItem $item, string $regime, bool $estero): array
    {
        if ($item->vat_kind === InvoiceItem::VAT_ART15) {
            return [0.0, 'N1', 'Escluse ex art. 15 DPR 633/72'];
        }

        if ($regime === Emittente::REGIME_FORFETTARIO) {
            return $estero
                ? [0.0, 'N2.1', 'Operazione non soggetta ai sensi dell\'art. 7-ter DPR 633/72']
                : [0.0, 'N2.2', 'Non soggetta ad IVA ai sensi dell\'art. 1, commi 54-89, Legge 190/2014'];
        }

        $aliquota = round((float) $invoice->vat_rate, 2);
        if ($aliquota > 0) {
            return [$aliquota, null, null];
        }
        if ($estero) {
            return [0.0, 'N2.1', 'Operazione non soggetta ai sensi dell\'art. 7-ter DPR 633/72'];
        }

        throw new SdiException('Fattura in regime ordinario con IVA a 0 verso un cliente italiano: non è possibile stabilire la natura dell\'operazione.');
    }

    /**
     * @return array<int, string>|null
     */
    private function causale(Invoice $invoice, Emittente $emittente, string $regime): ?array
    {
        $testi = [];
        if ($regime === Emittente::REGIME_FORFETTARIO) {
            $testi[] = $emittente->notaFiscale() ?? self::DICITURA_FORFETTARIO;
        }
        if (filled($invoice->subject)) {
            $testi[] = (string) $invoice->subject;
        }

        // Lo SdI accetta righe di causale da 200 caratteri al massimo.
        $righe = [];
        foreach ($testi as $testo) {
            foreach (mb_str_split(trim($testo), 200) as $pezzo) {
                $righe[] = $pezzo;
            }
        }

        return $righe ?: null;
    }

    /**
     * @return array<string, mixed>
     */
    private function datiTrasmissione(Client $client, bool $estero): array
    {
        $codice = strtoupper(trim((string) $client->ei_code));
        if ($codice === '') {
            $codice = $estero ? 'XXXXXXX' : '0000000';
        }

        return array_filter([
            'codice_destinatario' => $codice,
            'pec_destinatario' => $codice === '0000000' && filled($client->certified_email) ? (string) $client->certified_email : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function cedente(Emittente $emittente, string $regime): array
    {
        $cf = strtoupper(trim((string) $emittente->codice_fiscale));

        return [
            'dati_anagrafici' => array_filter([
                'id_fiscale_iva' => ['id_paese' => 'IT', 'id_codice' => $this->soloCodice((string) $emittente->partita_iva, 'IT')],
                'codice_fiscale' => $cf !== '' ? $cf : null,
                'anagrafica' => $this->anagrafica($emittente->nome, $this->isPersonaFisica($cf)),
                'regime_fiscale' => $regime,
            ]),
            'sede' => array_filter([
                'indirizzo' => (string) $emittente->indirizzo,
                'cap' => (string) $emittente->cap,
                'comune' => (string) $emittente->citta,
                'provincia' => filled($emittente->provincia) ? strtoupper((string) $emittente->provincia) : null,
                'nazione' => 'IT',
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function cessionario(Client $client, bool $estero): array
    {
        $paese = strtoupper((string) ($client->country_iso ?: 'IT'));
        $piva = trim((string) $client->vat_number);
        $cf = strtoupper(trim((string) $client->tax_code));
        $persona = $client->entity_type === 'person';

        $anagrafici = array_filter([
            'id_fiscale_iva' => $piva !== '' ? ['id_paese' => $paese, 'id_codice' => $this->soloCodice($piva, $paese)] : null,
            // Il codice fiscale ha senso solo per i soggetti italiani.
            'codice_fiscale' => ! $estero && $cf !== '' ? $cf : null,
            'anagrafica' => $this->anagrafica((string) $client->name, $persona),
        ]);

        return [
            'dati_anagrafici' => $anagrafici,
            'sede' => array_filter([
                'indirizzo' => (string) $client->address_street,
                // Per l'estero lo SdI vuole un CAP convenzionale.
                'cap' => $estero ? '00000' : (string) $client->address_postal_code,
                'comune' => (string) $client->address_city,
                'provincia' => ! $estero && filled($client->address_province) ? strtoupper((string) $client->address_province) : null,
                'nazione' => $paese,
            ]),
        ];
    }

    /**
     * Persona fisica: nome e cognome; altrimenti denominazione. Il nome è
     * quello registrato in TrackFlow: la prima parola è il nome, il resto il
     * cognome.
     *
     * @return array<string, string>
     */
    private function anagrafica(string $nome, bool $persona): array
    {
        $nome = trim(preg_replace('/\s+/', ' ', $nome) ?? $nome);
        if ($persona && str_contains($nome, ' ')) {
            [$primo, $resto] = explode(' ', $nome, 2);

            return ['nome' => $primo, 'cognome' => $resto];
        }

        return ['denominazione' => mb_substr($nome, 0, 80)];
    }

    /**
     * @return array<int, string>
     */
    private function mancantiEmittente(Emittente $e): array
    {
        $mancanti = [];
        foreach (['partita_iva' => 'P.IVA', 'indirizzo' => 'indirizzo', 'cap' => 'CAP', 'citta' => 'città'] as $campo => $label) {
            if (blank($e->{$campo})) {
                $mancanti[] = $label.' dell\'emittente (pagina Emittenti)';
            }
        }

        return $mancanti;
    }

    /**
     * @return array<int, string>
     */
    private function mancantiCliente(Client $c): array
    {
        $mancanti = [];
        if (blank($c->vat_number) && blank($c->tax_code)) {
            $mancanti[] = 'P.IVA o codice fiscale del cliente';
        }
        if (blank($c->address_street)) {
            $mancanti[] = 'indirizzo del cliente';
        }
        if (blank($c->address_city)) {
            $mancanti[] = 'città del cliente';
        }
        if (! $this->isEstero($c) && blank($c->address_postal_code)) {
            $mancanti[] = 'CAP del cliente';
        }

        return $mancanti;
    }

    private function isEstero(Client $client): bool
    {
        return strtoupper((string) ($client->country_iso ?: 'IT')) !== 'IT';
    }

    private function isPersonaFisica(string $cf): bool
    {
        return (bool) preg_match('/^[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z]$/', $cf);
    }

    /**
     * Partita IVA senza il prefisso del paese, se c'è.
     */
    private function soloCodice(string $piva, string $paese): string
    {
        $piva = strtoupper(str_replace(' ', '', $piva));

        return str_starts_with($piva, $paese) ? substr($piva, strlen($paese)) : $piva;
    }

    private function descrizione(InvoiceItem $item): string
    {
        $testo = trim((string) $item->name);
        // Nome troncato con «…»: la descrizione completa è nel campo apposito.
        if (str_ends_with($testo, '…') && filled($item->description)) {
            $testo = trim((string) $item->description);
        } elseif (filled($item->description) && ! str_contains($testo, trim((string) $item->description))) {
            $testo = trim($testo.' - '.trim((string) $item->description));
        }

        return mb_substr($testo !== '' ? $testo : 'Prestazione', 0, 1000);
    }

    private function importo(float $valore): string
    {
        return number_format($valore, 2, '.', '');
    }
}
