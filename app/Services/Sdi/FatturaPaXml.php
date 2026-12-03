<?php

namespace App\Services\Sdi;

use DOMDocument;
use DOMElement;

/**
 * Trasforma la fattura preparata da FatturaPaBuilder (campi FatturaPA in
 * snake_case, già nell'ordine dello schema) nell'XML FatturaPA 1.2 che lo SdI
 * riceve.
 *
 * I nomi dei campi diventano gli elementi dello schema (dati_trasmissione →
 * DatiTrasmissione); le liste diventano elementi ripetuti (una DettaglioLinee
 * per riga). Le poche sigle maiuscole dello schema (IVA, CAP, IBAN, PEC) sono
 * elencate a parte.
 */
class FatturaPaXml
{
    public const NAMESPACE_FATTURA = 'http://ivaservizi.agenziaentrate.gov.it/docs/xsd/fatture/v1.2';

    /** Nomi dello schema che non si ottengono mettendo in maiuscolo l'iniziale. */
    private const NOMI = [
        'id_fiscale_iva' => 'IdFiscaleIVA',
        'aliquota_iva' => 'AliquotaIVA',
        'esigibilita_iva' => 'EsigibilitaIVA',
        'cap' => 'CAP',
        'iban' => 'IBAN',
        'abi' => 'ABI',
        'cab' => 'CAB',
        'bic' => 'BIC',
        'pec_destinatario' => 'PECDestinatario',
        'codice_cup' => 'CodiceCUP',
        'codice_cig' => 'CodiceCIG',
    ];

    /**
     * @param  array<string, mixed>  $fattura  risultato di FatturaPaBuilder::build()
     * @param  string  $progressivo  identificativo dell'invio, alfanumerico, al massimo 10 caratteri
     */
    public function xml(array $fattura, string $progressivo): string
    {
        $header = $fattura['fattura_elettronica_header'] ?? null;
        if (! is_array($header) || ! isset($header['cedente_prestatore']['dati_anagrafici']['id_fiscale_iva'])) {
            throw new SdiException('Fattura senza intestazione: non si può trasformare in XML.');
        }

        // Lo schema vuole in testa i dati di chi trasmette: è l'emittente stesso,
        // l'intermediario poi li sostituisce con i suoi se serve.
        $header['dati_trasmissione'] = [
            'id_trasmittente' => $header['cedente_prestatore']['dati_anagrafici']['id_fiscale_iva'],
            'progressivo_invio' => self::progressivo($progressivo),
            'formato_trasmissione' => 'FPR12',
            ...($header['dati_trasmissione'] ?? []),
        ];
        $fattura['fattura_elettronica_header'] = $header;

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $root = $doc->createElementNS(self::NAMESPACE_FATTURA, 'p:FatturaElettronica');
        $root->setAttribute('versione', 'FPR12');
        $doc->appendChild($root);

        $this->figli($doc, $root, $fattura);

        return (string) $doc->saveXML();
    }

    /**
     * Progressivo d'invio accettato dallo schema: lettere e cifre, 1-10 caratteri.
     */
    public static function progressivo(string $valore): string
    {
        $pulito = preg_replace('/[^A-Za-z0-9]/', '', $valore) ?? '';

        return substr($pulito !== '' ? $pulito : '1', -10);
    }

    public static function nome(string $chiave): string
    {
        return self::NOMI[$chiave] ?? implode('', array_map('ucfirst', explode('_', $chiave)));
    }

    /**
     * @param  array<string, mixed>  $dati
     */
    private function figli(DOMDocument $doc, DOMElement $padre, array $dati): void
    {
        foreach ($dati as $chiave => $valore) {
            if ($valore === null || $valore === [] || $valore === '') {
                continue;
            }

            $nome = self::nome((string) $chiave);
            $elementi = is_array($valore) && array_is_list($valore) ? $valore : [$valore];

            foreach ($elementi as $elemento) {
                $nodo = $doc->createElement($nome);
                if (is_array($elemento)) {
                    $this->figli($doc, $nodo, $elemento);
                } else {
                    $nodo->appendChild($doc->createTextNode($this->testo($elemento)));
                }
                $padre->appendChild($nodo);
            }
        }
    }

    private function testo(mixed $valore): string
    {
        return match (true) {
            is_bool($valore) => $valore ? 'SI' : 'NO',
            default => (string) $valore,
        };
    }
}
