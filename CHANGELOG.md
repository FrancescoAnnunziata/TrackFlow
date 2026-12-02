# Changelog

Le modifiche a TrackFlow che cambiano qualcosa per chi lo usa: funzioni nuove,
comportamenti diversi, correzioni che si notano. Le più recenti in alto, una
sezione per giorno di rilascio su `master`. Il dettaglio tecnico resta nei
commit e nelle PR.

## 2026-12-02

### Contratti e controllo delle fatture di fine mese
- Nuova sezione **Controllo Finanziario → Contratti**. Ogni contratto con un
  cliente registra inizio e fine, rinnovo tacito, preavviso, cadenza di
  fatturazione (mensile, trimestrale, semestrale, annuale), fatturazione
  anticipata o posticipata, voci economiche e PDF firmato. Un cliente può avere
  più contratti.
- La colonna **Fatturazione** dell'elenco dice per ogni contratto se le fatture
  dovute sono state emesse: «In regola», «Da fatturare: <periodo>» o «In bozza:
  <periodo>». Il filtro «Solo da fatturare» mostra solo i contratti scoperti.
- Nel modulo fattura c'è il campo **Contratti**: indica quali contratti la
  fattura copre, anche più d'uno. «Genera fattura» lo compila da solo.
- Sui preventivi accettati c'è il pulsante **Segna come completato**. Un
  preventivo completato senza fattura collegata viene segnalato da fatturare.
- A mezzanotte dell'ultimo giorno del mese parte una **mail** con i contratti
  da fatturare o in bozza e i preventivi completati senza fattura. Parte anche
  quando è tutto in regola.
- Nuova pagina **Impostazioni → Notifiche**: da lì si scelgono i destinatari
  della mail di fine mese e del promemoria dei rinnovi degli abbonamenti, senza
  passare dal file di configurazione del server.
- L'assistente legge contratti e stato della fatturazione (strumento
  `read_contracts`), solo per chi gestisce la finanza. Il commercialista non
  vede i contratti.
- Non si possono ancora proporre dall'assistente la creazione di un contratto
  né «Segna come completato»: si fanno a mano.

## 2026-12-01

### Import dei movimenti bancari
- Le righe **PRE-ADDEBITO** degli estratti InBank non vengono più importate: il
  pagamento arriva con l'estratto successivo come «PAGAMENTO TRAMITE POS», e
  importarle entrambe raddoppiava l'uscita.

### Sicurezza
- Filament aggiornato a 5.12.3: chiusi gli avvisi di sicurezza pubblicati il
  28/11/2026.
