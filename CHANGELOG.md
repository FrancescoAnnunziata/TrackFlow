# Changelog

Le modifiche a TrackFlow che cambiano qualcosa per chi lo usa: funzioni nuove,
comportamenti diversi, correzioni che si notano. Le più recenti in alto, una
sezione per giorno di rilascio su `master`. Il dettaglio tecnico resta nei
commit e nelle PR.

## 2026-12-31

### Limiti contro i bot sulle pagine pubbliche
- Schermata di accesso, reset della password, link dei preventivi, QR degli
  asset e calendario degli abbonamenti accettano al massimo 60 visite al minuto
  dalla stessa connessione. Oltre il limite compare «Troppe richieste» e basta
  attendere un minuto. Chi ha già fatto l'accesso non ha limiti.
- «Password dimenticata?» accetta al massimo 10 richieste l'ora dalla stessa
  connessione.

### Sicurezza
- Aggiornate le librerie `openspout` (lettura degli estratti conto in Excel e
  ODS) e `nette/php-generator`: chiusi gli avvisi pubblicati fra il 28 e il
  31/12/2026.

## 2026-12-30

### Fatture della P.IVA di Giorgio: invio da TrackFlow
- I clienti di Giorgio Giotto si fatturano da TrackFlow con «Invia allo SdI».
  La **Guida** non rimanda più a Fiscozen per emettere le fatture e spiega
  dove scaricare i PDF da mandare ad Anna Messa.
- Nella scheda **Cliente** c'è il campo **Ragione sociale**: è il nome scritto
  sulle fatture (SdI e Fatture in Cloud). Negli elenchi resta il **Nome**. Se
  la ragione sociale è vuota, in fattura va il Nome, come prima.

### Incassi Shopify: collegamento con le nuove app
- TrackFlow può collegarsi a Shopify con le app del nuovo pannello
  sviluppatori e rinnova da solo la chiave di accesso, che dura 24 ore.
- La sincronizzazione dei **Corrispettivi e-commerce** parte dal 5 dicembre
  2026. I giorni precedenti, inseriti dal registro di Fiscozen, non vengono
  contati due volte.

### Guida: come registrare gli F24 con la quietanza
- La **Guida** spiega che la quietanza di un F24 la recupera Giorgio
  (dall'Agenzia delle Entrate o dalla banca), come caricarla con «Riconcilia
  come costo (con PDF)» e quale Conto scegliere in base ai codici tributo.
- L'**assistente** avvisa che la sua proposta di costo non può allegare la
  quietanza e indica la procedura con il PDF.

## 2026-12-03

### Fatturazione elettronica della P.IVA personale tramite Openapi
- Dal 2027 le fatture di Giorgio Giotto partono da TrackFlow verso lo SdI
  tramite **Openapi**, al posto di A-Cube, che non ha piani per una P.IVA
  forfettaria con pochi documenti. Il pulsante «Invia allo SdI», la
  numerazione e gli esiti funzionano come previsto.
- Gli esiti SdI e le fatture ricevute arrivano a TrackFlow appena Openapi li
  segnala, senza aspettare il controllo orario, che resta come verifica.
- Nella pagina **Emittenti** il canale di invio si chiama ora «Openapi».

## 2026-12-02

### Le condizioni di fatturazione passano dal cliente al contratto
- Modello (a ore, a giornata, forfait), tariffe, minimo di ore, forfait e
  righe di dettaglio, extra fisso, conguaglio ed etichetta delle righe si
  impostano sul **contratto**, nella sezione «Calcolo della fattura». Sulla
  scheda cliente restano emittente, IVA, modalità di pagamento e tariffe per
  persona, più l'elenco dei suoi contratti.
- **Genera fattura** (dall'elenco Fatture e dall'elenco Clienti) usa i
  contratti del cliente che hanno un periodo che comincia nel mese scelto. Se
  sono più d'uno, crea una sola fattura con le voci di ciascuno e la collega a
  tutti.
- Su un mese in cui non comincia il periodo di nessun contratto la fattura non
  si genera, e il riepilogo lo dice prima. Evita di generare un trimestre
  anticipato sul mese sbagliato.
- Quando la fattura non si genera perché nel mese scelto non comincia un
  periodo, il messaggio dice per ogni contratto quali sono i mesi di inizio,
  quale mese scegliere per il periodo in corso e quando comincia il prossimo.
  Se il cliente non ha contratti periodici, lo dice.
- Il riepilogo dentro «Genera fattura» compare anche nel pulsante dell'elenco
  Clienti e mostra i contratti che entrano in fattura.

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
