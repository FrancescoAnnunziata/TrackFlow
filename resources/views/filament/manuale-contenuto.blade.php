{{--
    Il contenuto del manuale operativo, senza il guscio della pagina.

    Sta a parte perché lo leggono in due: la pagina Guida, che lo mostra a
    schermo con il suo CSS, e l'assistente AI, che lo riceve nel system prompt
    per poter rispondere secondo le nostre procedure invece che in generale.
    Una copia sola: se le istruzioni cambiano, cambiano per entrambi.
--}}

        {{-- Intro --}}
        <div class="g-card">
            <p class="g-title">Guida alla fatturazione</p>
            <p>Manuale operativo per emettere le fatture ai clienti con TrackFlow, dall'inizio alla fine:
                <strong>generare la fattura</strong>, <strong>aggiungere i rimborsi spese</strong>,
                <strong>emetterla</strong>, <strong>importare i movimenti bancari</strong> e
                <strong>riconciliare</strong>. Segui i passaggi nell'ordine.</p>
            <div class="g-callout g-warn">
                <strong>Da tenere a mente:</strong> per i clienti su Fatture in Cloud il <strong>numero</strong> e il
                <strong>PDF</strong> non li fa TrackFlow — li assegna e genera Fatture in Cloud all'invio. In TrackFlow
                prepari e controlli la fattura, poi la spedisci.
            </div>
        </div>

        {{-- Contesto: cosa fai e perché conta --}}
        <div class="g-card">
            <p class="g-h">👋 Cosa fai qui e perché è importante</p>
            <p>Ogni fine mese, con TrackFlow, si fa due cose: <strong>fatturare i clienti</strong> (farci pagare per il
                lavoro fatto) e <strong>mettere in ordine i conti</strong> — far tornare ogni euro che entra o esce dalla
                banca con un documento che lo giustifica (una fattura, un costo). Il tuo compito è portare a termine
                questo giro completo, dalla fattura fino alla riconciliazione dei movimenti bancari.</p>
            <p class="g-sub">Perché è importante farlo bene:</p>
            <ul class="g-list">
                <li><strong>I clienti pagano</strong> solo se le fatture escono corrette e complete (ore, rimborsi, importi giusti).</li>
                <li><strong>La commercialista</strong> usa questi dati per l'IVA e le dichiarazioni: un rimborso o un importo sbagliato, dopo, è lungo e complicato da correggere.</li>
                <li><strong>Sappiamo sempre come siamo messi</strong>: quali fatture restano da incassare, cosa abbiamo pagato, cosa manca.</li>
            </ul>
            <div class="g-callout g-info"><strong>Regola d'oro:</strong> nel dubbio <strong>non inventare</strong> — chiedi a Giorgio. Una fattura emessa o una riconciliazione sbagliata costano tempo a sistemare; una domanda in più no.</div>
        </div>

        {{-- Ciclo in 8 mosse --}}
        <div class="g-card">
            <p class="g-h">Il ciclo in 9 mosse</p>
            <ol class="g-steps g-overview">
                <li><span class="g-num">1</span> Controlla i <strong>contratti</strong> del cliente (menu <strong>Contratti</strong>)</li>
                <li><span class="g-num">2</span> Genera la bozza (<strong>Fatture</strong> → <em>Genera fattura</em>)</li>
                <li><span class="g-num">3</span> Controlla righe, rimborsi e note</li>
                <li><span class="g-num">4</span> Emetti: <em>Invia a Fatture in Cloud</em> (G8Labs) o <em>Invia allo SdI</em> (G. Giotto)</li>
                <li><span class="g-num">5</span> Importa i movimenti delle banche</li>
                <li><span class="g-num">6</span> Riconcilia le fatture <strong>attive</strong> (incassi)</li>
                <li><span class="g-num">7</span> Riconcilia le fatture <strong>passive</strong> (pagamenti) <span class="g-muted">— arrivano da sole da Fatture in Cloud</span></li>
                <li><span class="g-num">8</span> Sistema i <strong>movimenti rimasti</strong> (costi, giroconti) e segna gli <strong>abbonamenti</strong></li>
                <li><span class="g-num">9</span> Invia la documentazione al <strong>commercialista</strong> (Anna Messa)</li>
            </ol>
        </div>

        {{-- Processo di fine mese --}}
        <div class="g-card">
            <p class="g-h">📅 Il processo di fine mese</p>
            <p>A fine mese si emettono le fatture di tutti i clienti attivi. Ci sono <strong>due canali</strong> a
                seconda dell'intestatario, e cambia il modo in cui la fattura «esce».</p>
            <div class="g-channels">
                <div class="g-channel green">
                    <p class="g-ct">G8Labs → Fatture in Cloud</p>
                    <p>Le crei in TrackFlow e con <em>«Invia a Fatture in Cloud»</em> partono <strong>in automatico</strong>. <strong>IVA sempre 22%</strong>.</p>
                </div>
                <div class="g-channel purple">
                    <p class="g-ct">Giorgio Giotto → Openapi (SdI)</p>
                    <p>Le crei in TrackFlow e con <em>«Invia allo SdI»</em> partono <strong>direttamente da TrackFlow</strong>, che assegna anche il numero. <strong>IVA sempre 0%</strong> (forfettario).</p>
                </div>
            </div>
            <p class="g-sub">Quali clienti fatturare</p>
            <p>Lo dicono i <strong>contratti</strong>: menu <strong>Controllo Finanziario → Contratti</strong>, filtro
                <em>Solo da fatturare</em>. Cadenza, tariffe e modello di ogni cliente sono scritti nel suo contratto e
                TrackFlow li applica da solo quando generi la fattura. La mail di fine mese riporta lo stesso elenco.</p>
        </div>

        {{-- Contratti e controllo di fine mese --}}
        <div class="g-card">
            <p class="g-h">📄 I contratti e la mail di fine mese</p>
            <p>Ogni accordo con un cliente è registrato come <strong>contratto</strong>: menu <strong>Controllo
                Finanziario → Contratti</strong>. Un cliente può averne più d'uno, ciascuno con la sua cadenza. Del
                contratto TrackFlow conosce inizio e fine, rinnovo tacito, preavviso, <strong>cadenza di
                fatturazione</strong> (mensile, trimestrale, semestrale, annuale) e se si fattura <strong>anticipato</strong>
                (a inizio periodo) o <strong>posticipato</strong> (a periodo finito). Il PDF firmato è allegato al contratto:
                si scarica con <span class="g-kbd">PDF firmato</span>.</p>
            <p class="g-sub">Come TrackFlow capisce se manca una fattura</p>
            <ul class="g-list">
                <li>Dalla cadenza ricava i periodi, a partire dal mese di inizio del contratto.</li>
                <li>Un periodo <strong>posticipato</strong> va fatturato dall'<strong>ultimo giorno</strong> del periodo;
                    uno <strong>anticipato</strong> dal <strong>primo giorno</strong>.</li>
                <li>Il periodo è fatturato se c'è una fattura di quel contratto il cui periodo <em>dal/al</em> lo comprende.
                    Se quella fattura è ancora una bozza, il periodo risulta <strong>in bozza</strong>.</li>
                <li>Con il rinnovo tacito, alla scadenza il contratto continua da solo di anno in anno. Un contratto senza
                    cadenza (una tantum) è solo archivio: non viene controllato.</li>
                <li>Si guardano gli ultimi sei mesi.</li>
            </ul>
            <p>Lo stato si vede nella colonna <strong>Fatturazione</strong> dell'elenco Contratti: <em>In regola</em>,
                <em>Da fatturare: novembre 2026</em>, <em>In bozza: novembre 2026</em>. Il filtro <em>Solo da fatturare</em>
                mostra solo quelli scoperti.</p>
            <div class="g-callout g-info">
                <strong>La mail di fine mese.</strong> A mezzanotte dell'ultimo giorno del mese parte una mail con i
                contratti da fatturare o in bozza e i preventivi completati senza fattura. I destinatari si scelgono in
                <strong>Impostazioni → Notifiche</strong>: si scrive un indirizzo, si preme Invio, poi
                <span class="g-kbd">Salva</span>. Arriva anche quando è
                tutto in regola, con oggetto <em>«tutto in regola»</em>: se non arriva, qualcosa non ha funzionato.
                La stessa domanda si può fare all'assistente: <em>«ho fatto tutte le fatture di questo mese?»</em>.
            </div>
            <div class="g-callout g-warn">
                <strong>La fattura deve indicare il contratto.</strong> Con <span class="g-kbd">Genera fattura</span> lo fa
                da sola. Se crei o modifichi una fattura a mano, nel campo <strong>Contratti</strong> scegli il contratto
                che copre: se il cliente ne ha uno solo in corso è già selezionato. Una fattura senza contratto, emessa
                dopo che il contratto è stato registrato, per il controllo non conta.
            </div>
        </div>

        {{-- STEP 1 --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">1</span><p class="g-h">Prima di iniziare: cliente e contratto</p></div>
            <p>Una fattura nasce dal <strong>contratto</strong>. Menu <strong>Controllo Finanziario → Contratti</strong> →
                apri il contratto del cliente. Nella sezione <strong>Calcolo della fattura</strong> verifica:</p>
            <ul class="g-list">
                <li><strong>Cadenza</strong> e <strong>Fatturazione</strong> (anticipata o posticipata): decidono quale
                    periodo si fattura.</li>
                <li><strong>Modello</strong> (A ore / A giornata / Forfait) e le <strong>tariffe</strong>: decidono come
                    vengono calcolate le righe. L'<strong>Etichetta delle righe</strong> è il testo che compare in
                    fattura.</li>
            </ul>
            <p>Sulla scheda del <strong>cliente</strong> (menu <strong>Clienti</strong>, sezione
                <strong>Fatturazione</strong>) restano i dati che valgono per tutti i suoi contratti:</p>
            <ul class="g-list">
                <li><strong>Emittente</strong>: chi fattura il cliente. <em>G8 Labs · Fatture in Cloud</em> per i clienti della società, che si fatturano da TrackFlow; <em>Giorgio Giotto · Openapi</em> per quelli della P.IVA personale. Si fatturano tutti da TrackFlow.</li>
                <li><strong>IVA (%)</strong>, modalità di pagamento e, se serve, la tariffa oraria di una persona diversa
                    da quella del contratto (<em>Tariffe per utente</em>).</li>
                <li>Nei <strong>Dati fiscali</strong>: almeno <strong>P.IVA</strong> <em>oppure</em> <strong>Codice Fiscale</strong>. Senza, l'invio della fattura si blocca. Servono anche il <strong>Codice destinatario (SDI)</strong> oppure la <strong>PEC</strong>: se mancano, il cliente trova la fattura solo nel suo cassetto fiscale.</li>
                <li>Nell'<strong>Anagrafica</strong>: il <strong>Nome</strong> è quello che vedi negli elenchi, la <strong>Ragione sociale</strong> è quella scritta sulle fatture. Compilala quando i due nomi sono diversi (per esempio <em>Calzedonia</em> si fattura a <em>QODE S.R.L.</em>). Se è vuota si usa il Nome.</li>
            </ul>
            <div class="g-callout g-note" style="margin-top:.6rem">
                Ragione sociale, P.IVA, indirizzo e IBAN di <strong>G8 Labs</strong> e della <strong>P.IVA di Giorgio</strong> stanno nella pagina <strong>Emittenti</strong> (gruppo <em>Impostazioni</em>): sono le intestazioni dei preventivi e delle fatture. Lì si vedono anche il canale di invio e il regime fiscale di ogni anno. Si cambiano solo su indicazione di Giorgio.
            </div>
            <div class="g-callout g-info">Se il contratto è già a posto (fattura ricorrente), salta al passo 2.</div>
        </div>

        {{-- STEP 2 --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">2</span><p class="g-h">Genera la fattura</p></div>
            <ol class="g-ol">
                <li>Menu <strong>Fatture</strong>.</li>
                <li>In alto a destra <span class="g-kbd">Genera fattura</span> (pulsante blu). Si apre <em>«Genera fattura da cliente e periodo»</em>. Lo stesso pulsante c'è su ogni riga dell'elenco <strong>Clienti</strong>.</li>
                <li>Scegli il <strong>Cliente</strong> e l'<strong>Inizio periodo</strong> (il mese; la durata la decide la cadenza del contratto).</li>
                <li><span class="g-kbd">Genera</span>. Compare <em>«Bozza fattura generata»</em> e ti ritrovi nella fattura, con le righe già calcolate.</li>
            </ol>
            <p class="g-muted">Entrano in fattura i contratti del cliente che hanno un periodo che comincia nel mese scelto: se sono più d'uno, una sola fattura con le voci di ciascuno. La fattura resta collegata a quei contratti (campo <strong>Contratti</strong>): è così che la mail di fine mese sa che il periodo è fatturato. Se nel mese non comincia il periodo di nessun contratto, TrackFlow non genera niente e lo dice nel riepilogo.</p>
            <div class="g-callout g-info">C'è anche <span class="g-kbd">Crea vuota</span> per partire da zero, ma nel 99% dei casi si usa <strong>Genera fattura</strong>: fa il lavoro partendo da ore e spese del periodo.</div>
        </div>

        {{-- STEP 2b: il caso del trimestre anticipato --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">2b</span><p class="g-h">⚠️ Contratti anticipati: attenzione a quale periodo generi</p></div>
            <p>Su un contratto <strong>anticipato con conguaglio</strong> (per esempio trimestrale) si fattura in anticipo
                il periodo che <em>deve ancora iniziare</em>, e sulla stessa fattura si fa il <strong>conguaglio</strong>
                del periodo appena chiuso.</p>
            <div class="g-callout g-warn">
                <strong>La conseguenza da ricordare:</strong> <strong>ore e rimborsi spese arrivano dal periodo
                <u>precedente</u></strong>, non da quello che stai fatturando. Sono costi già sostenuti, quindi
                appartengono al periodo chiuso.
            </div>
            <p class="g-sub">Che vuol dire in pratica</p>
            <p>Con un trimestrale che parte a settembre, per riaddebitare le spese di <strong>giugno–agosto</strong>
                generi il trimestre che parte a <strong>settembre</strong>. I mesi in cui non comincia un trimestre del
                contratto (per esempio agosto) non si possono scegliere: il riepilogo lo dice prima di generare, indica
                quale periodo comprende il mese scelto e in quale mese comincia il prossimo.</p>
            <div class="g-tablewrap">
                <table class="g-table">
                    <thead><tr><th>Inizio periodo</th><th>Trimestre fatturato</th><th>Spese e ore prese da</th></tr></thead>
                    <tbody>
                        <tr><td class="name">01/06</td><td>giu – ago</td><td>mar – mag</td></tr>
                        <tr><td class="name">01/09</td><td>set – nov</td><td>giu – ago</td></tr>
                        <tr><td class="name">01/12</td><td>dic – feb</td><td>set – nov</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="g-callout g-info">
                <strong>Non devi ricordartelo a memoria:</strong> nel popup <em>«Genera fattura»</em>, appena scegli il
                cliente compare un <strong>riepilogo</strong> che dice canale, IVA, quali contratti entrano in fattura e — soprattutto —
                <strong>da quale periodo arrivano le spese e quante ne ha trovate</strong>. Se dice «nessuna spesa da
                riaddebitare» ma tu sai che ce ne sono, hai sbagliato trimestre: cambia «Inizio periodo» e ricontrolla
                <u>prima</u> di generare.
            </div>
            <p class="g-muted">Se non trovi la riga «Rimborsi spese» dove te l'aspettavi, non è un errore dell'app: quelle
                spese usciranno sulla fattura del trimestre successivo. Nel dubbio, chiedi a Giorgio.</p>
        </div>

        {{-- STEP 3 --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">3</span><p class="g-h">Controlla e ritocca la bozza</p></div>
            <p>Sei nella fattura in modifica. Verifica le sezioni:</p>
            <ul class="g-list">
                <li><strong>Intestazione</strong> — Data emissione, Cliente, Stato (resta <em>Bozza</em>). Il <strong>Numero</strong> va lasciato <strong>vuoto</strong> per i clienti Fatture in Cloud.</li>
                <li><strong>Periodo</strong> — «dal / al» e <strong>IVA (%)</strong>.</li>
                <li><strong>Righe fattura</strong> — ogni riga ha <em>Descrizione, Q.tà, U.m., Prezzo</em> e il campo <strong>IVA: Standard</strong> o <strong>Art. 15</strong>. Modificabili, riordinabili, con <span class="g-kbd">Aggiungi riga</span>.</li>
                <li><strong>Note</strong> — testo che finisce in fondo alla fattura.</li>
            </ul>
            <p>Quando è a posto, <strong>salva</strong>.</p>
            <div class="g-callout g-info"><strong>Standard vs Art. 15:</strong> le righe <em>Standard</em> pagano l'IVA; le righe <em>Art. 15</em> (rimborsi spese) entrano nel totale ma <strong>non</strong> nell'IVA.</div>
        </div>

        {{-- STEP 3b rimborsi --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">3b</span><p class="g-h">I rimborsi spese (art. 15)</p></div>
            <p>Non serve aggiungerli a mano: alla generazione TrackFlow raccoglie le <strong>Spese</strong> del cliente e periodo non ancora fatturate e le mette in un'unica riga <strong>«Rimborsi spese»</strong> in <strong>Art. 15</strong>. Il dettaglio finisce nelle <strong>Note</strong>.</p>
            <p>Perché una spesa entri nel rimborso, nel menu <strong>Spese</strong> deve avere:</p>
            <ul class="g-list">
                <li>il <strong>Cliente</strong> valorizzato (a chi va riaddebitata),</li>
                <li>e non essere già stata inclusa in una fattura precedente.</li>
            </ul>
            <div class="g-callout g-danger">
                <strong>✅ Controllo obbligatorio prima di emettere (per ogni cliente):</strong> verifica che ogni
                rimborso sia <strong>segnato correttamente</strong>, cioè che l'<strong>importo in TrackFlow sia identico
                a quello sullo scontrino/foto</strong>. Apri la spesa nel menu <strong>Spese</strong>, guarda l'allegato e
                confronta: se non coincide (es. scontrino 45 € ma in TrackFlow 30 €), <strong>correggi prima di
                generare</strong>. È l'errore più frequente e il più difficile da sistemare dopo l'invio.
            </div>
            <div class="g-callout g-warn">
                <strong>Non confondere:</strong> il menu <strong>Rimborsi spese</strong> è un'altra cosa — sono i soldi da
                <em>restituire a chi ha anticipato di tasca propria</em>, non finiscono nella fattura al cliente. Per la
                fatturazione ti serve il menu <strong>Spese</strong>.
            </div>
            <div class="g-callout g-note">
                <strong>Collegare la spesa al pagamento (facoltativo).</strong> Nel menu <strong>Spese</strong>, su ogni
                riga c'è <span class="g-kbd">Collega movimento</span>: serve a segnare con quale uscita bancaria quella
                spesa è stata pagata. <strong>Non è una riconciliazione</strong> e non cambia nessun totale — è solo
                memoria, per ritrovare a distanza di mesi il pagamento dietro uno scontrino. L'uscita in banca si
                riconcilia lo stesso, alla fattura passiva o al costo.
            </div>
        </div>

        {{-- STEP 4 emetti --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">4</span><p class="g-h">Emetti la fattura</p></div>
            <p>Qui il percorso cambia a seconda del canale del cliente (vedi tabella «Processo di fine mese»).</p>
            <div class="g-block green">
                <p class="g-bt">Clienti G8Labs (Fatture in Cloud) — automatico</p>
                <ol class="g-ol">
                    <li>Apri la fattura (<em>Visualizza</em>).</li>
                    <li>In alto <span class="g-kbd">Invia a Fatture in Cloud</span> e conferma.</li>
                    <li>FiC <strong>assegna il numero</strong>, lo stato passa a <strong>Inviata</strong>, compare l'icona a <strong>nuvola</strong> (colonna «FIC»).</li>
                    <li>Su <strong>Fatture in Cloud</strong> scarichi il PDF e completi/verifichi l'invio allo SDI.</li>
                </ol>
            </div>
            <div class="g-block purple">
                <p class="g-bt">Clienti Giorgio Giotto (Openapi) — invio da TrackFlow</p>
                <p>Fiscozen non si usa più: la fattura parte da TrackFlow, con <strong>IVA 0%</strong>. Il pulsante manda una fattura <strong>vera</strong> all'Agenzia delle Entrate: controlla tutto prima di premerlo. La <strong>prima fattura del 2027</strong> si invia solo dopo l'ok di Giorgio.</p>
                <ol class="g-ol">
                    <li>Genera la fattura come sempre e controllala. Lascia vuoto il <strong>Numero</strong>.</li>
                    <li>Apri la fattura (<em>Visualizza</em>) e premi <span class="g-kbd">Invia allo SdI</span>. TrackFlow assegna il numero successivo della serie dell'anno (per esempio <em>3/2027</em>, le note di credito <em>NC/1/2027</em>) e la invia.</li>
                    <li>Se mancano dati (P.IVA o codice fiscale, indirizzo, CAP del cliente, oppure dati dell'emittente) l'invio si ferma prima di assegnare il numero e dice cosa completare.</li>
                    <li>L'esito arriva in genere entro qualche minuto e TrackFlow lo registra da solo; in più lo ricontrolla ogni ora. Per verificarlo subito c'è <span class="g-kbd">Aggiorna esito SdI</span>. Lo trovi nella sezione <strong>Fattura elettronica (SdI)</strong> della fattura e nella colonna <strong>SdI</strong> dell'elenco.</li>
                    <li>Quando arriva l'esito, il PDF della fattura viene allegato da solo.</li>
                    <li>Quando Giorgio ti conferma che il bonifico è arrivato, apri la fattura con <em>Modifica</em> e compila <strong>Pagata il</strong> con la data del bonifico. Lo stato passa da solo a <strong>Pagata</strong>.</li>
                </ol>
                <div class="g-callout g-warn" style="margin-top:.7rem">
                    <strong>La data «Pagata il» conta per la soglia del forfettario.</strong> Il conto della P.IVA non è in TrackFlow, quindi qui non c'è <span class="g-kbd">Registra incasso</span>: la data si scrive a mano. Una fattura senza data non entra nell'incassato della Dashboard finanziaria. Per una nota di credito il campo si chiama <strong>Rimborsata il</strong>: si compila solo se al cliente sono stati restituiti dei soldi.
                </div>
                <div class="g-callout g-note" style="margin-top:.6rem">
                    <strong>📍 Solo per Calzedonia:</strong> aggiungi <strong>a mano</strong>, prima dell'invio, anche il <strong>rimborso forfait trasferta</strong> presso la loro sede: <strong>100 € a giornata</strong>. Il numero di giornate <strong>te lo dice Giorgio</strong> (es. 3 giornate → 300 €). Va sempre inserito.
                </div>
                <div class="g-callout g-warn" style="margin-top:.6rem">
                    <strong>Università e altri enti pubblici:</strong> TrackFlow non gestisce ancora il loro formato di fattura. Non premere «Invia allo SdI» e avvisa Giorgio.
                </div>
                <div class="g-status"><span class="g-badge green">Consegnata</span><span>il cliente l'ha ricevuta. Fatto.</span></div>
                <div class="g-status"><span class="g-badge amber">Non consegnata</span><span>la fattura è <strong>valida ed emessa</strong>, ma lo SdI non è riuscito a recapitarla. Il cliente la trova nel suo cassetto fiscale: avvisalo e mandagli il PDF.</span></div>
                <div class="g-status"><span class="g-badge red">Scartata</span><span>per il fisco la fattura <strong>non esiste</strong>. Torna in bozza con lo stesso numero e gli admin ricevono una mail con il motivo. Correggi il dato indicato e premi <span class="g-kbd">Reinvia allo SdI</span>: va fatto <strong>entro 5 giorni</strong> dallo scarto, con lo stesso numero e la stessa data.</span></div>
                <div class="g-callout g-warn" style="margin-top:.7rem">
                    Una fattura consegnata <strong>non si modifica più</strong>. Per correggerla si emette una <strong>nota di credito</strong> collegata, che si invia allo stesso modo, e poi una fattura nuova.
                </div>
                <div class="g-callout g-note" style="margin-top:.6rem">
                    Le fatture <strong>ricevute</strong> dalla P.IVA arrivano da Openapi appena lo SdI le consegna e compaiono tra le fatture passive con emittente Giorgio Giotto, con il PDF allegato. Integrazioni e autofatture non si importano.
                </div>
            </div>
            <div class="g-callout g-warn">
                Se su un cliente G8Labs il pulsante <strong>non compare</strong>: o Fatture in Cloud non è collegato
                (pagina <strong>Fatture in Cloud</strong>, gruppo <em>Impostazioni</em>), o il cliente non è su FiC. Se dà
                <em>«Dati fiscali mancanti»</em>, aggiungi P.IVA o Codice Fiscale al cliente.
            </div>
        </div>

        {{-- Accesso a TrackFlow --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num gray">🔐</span><p class="g-h">Entrare in TrackFlow</p></div>
            <p>Si entra con email, password e il <strong>codice a sei cifre</strong> dell'app di autenticazione (i due fattori sono obbligatori per chi lavora in TrackFlow; i clienti ne sono esclusi). In alternativa c'è la passkey, spiegata qui sotto.</p>
            <p>Sulla schermata di accesso c'è <strong>«Ricorda questo dispositivo per 7 giorni»</strong>: spuntandola, su quel computer o telefono per una settimana non vengono più chiesti né password né codice. Passati i sette giorni l'accesso va rifatto per intero — <strong>succede una volta a settimana, non tutti i giorni</strong>.</p>
            <div class="g-callout g-warn"><strong>Spuntala solo su un dispositivo tuo.</strong> Su un computer condiviso o prestato, no: per una settimana chiunque lo usi entrerebbe in TrackFlow senza sapere né la password né il codice.</div>
            <p class="g-sub">Più comodo: la passkey</p>
            <p>Invece del codice puoi usare una <strong>passkey</strong>: l'impronta, il volto o il PIN del computer o del telefono. Si aggiunge una volta sola: dal menu in alto a destra (il tuo nome) apri <strong>«Sicurezza dell'accesso»</strong>, premi <span class="g-kbd">Aggiungi una passkey</span> e conferma con l'impronta o il PIN. L'app di autenticazione resta attiva come ripiego.</p>
            <p>Da quel momento, sulla schermata di accesso premi <span class="g-kbd">Accedi con passkey</span>: niente password e niente codice. La passkey vale solo sul dispositivo dove l'hai creata (o su quelli che la sincronizzano, come iPhone e Mac con lo stesso account Apple): su un altro computer si entra come prima, con password e codice.</p>
            <p class="g-sub">Se il codice non funziona</p>
            <p>Usa uno dei <strong>codici di recupero</strong> salvati quando hai attivato i due fattori. Se li hai persi insieme al telefono, scrivi a Giorgio: può azzerare i due fattori del tuo utente e te li fa riconfigurare.</p>
            <p class="g-sub">Se compare «Troppe richieste»</p>
            <p>È la protezione contro i programmi automatici. Sulla schermata di accesso attendi un minuto e riprova. Con «Password dimenticata?» si possono fare al massimo 10 richieste l'ora dalla stessa connessione: il messaggio indica tra quanti minuti riprovare. Una volta entrati questi limiti non ci sono.</p>
        </div>

        {{-- Accesso a Fatture in Cloud --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num gray">🔑</span><p class="g-h">Entrare in Fatture in Cloud per i controlli</p></div>
            <p>Per scaricare un PDF, verificare che una fattura sia partita allo SDI o controllare un dato, serve
                entrare nel pannello di <strong>Fatture in Cloud</strong>. Si entra con <strong>l'utenza di
                Giorgio</strong>: non ce n'è una separata.</p>
            <ol class="g-ol">
                <li>Vai su <strong>fattureincloud.it</strong> e premi <strong>Accedi</strong>.</li>
                <li>Utente: <strong>giorgio@g8labs.it</strong>. Poi <strong>non serve nessuna password</strong>: premi
                    <span class="g-kbd">Accedi senza password</span>. <span class="g-muted">Non chiederla a Giorgio, non
                    ti serve.</span></li>
                <li>Arriva un <strong>codice OTP via email</strong> sulla casella di Giorgio. Quella casella è
                    <strong>inoltrata in automatico anche alla tua</strong> (<strong>paola.colombo@g8labs.it</strong>):
                    il codice ti arriva subito, prendilo dalla tua posta e inseriscilo.</li>
                <li>Poi Fatture in Cloud chiede una <strong>conferma dall'app</strong>. L'app <em>Fatture in Cloud</em> è
                    <strong>già installata e configurata sul tuo telefono</strong>: aprila e approva l'accesso.</li>
            </ol>
            <div class="g-callout g-info">
                Se l'OTP non arriva entro un minuto, controlla lo spam prima di richiederne un altro: chiedendone uno
                nuovo il precedente smette di funzionare.
            </div>
            <div class="g-callout g-warn">
                Stai entrando con l'utenza di Giorgio: <strong>guarda e scarica</strong>, ma non modificare né emettere
                nulla direttamente da lì se non te l'ha chiesto lui.
            </div>
        </div>

        {{-- STEP 5 import movimenti --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">5</span><p class="g-h">Importa i movimenti delle banche</p></div>
            <p>Emesse le fatture, carichi i movimenti bancari: servono dopo per collegare gli incassi. Si fa
                <strong>una volta per conto</strong>, e i conti sono due: scarichi il CSV dal sito della banca e lo
                importi qui.</p>
            <p class="g-sub">I due conti, e chi scarica cosa</p>
            <div class="g-tablewrap">
                <table class="g-table">
                    <thead><tr><th>Conto</th><th>Chi scarica l'estratto</th></tr></thead>
                    <tbody>
                        <tr>
                            <td class="name">Vivid Business</td>
                            <td>✅ <strong>Fai da te.</strong> Hai le credenziali: entri, scarichi il CSV del periodo e
                                lo importi.</td>
                        </tr>
                        <tr>
                            <td class="name">InBank</td>
                            <td>🔑 <strong>Chiedi a Giorgio.</strong> Le credenziali al momento ce le ha solo lui: non
                                puoi entrare tu, fatti mandare il file CSV.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="g-callout g-info">
                Chiedi il file di InBank <strong>prima</strong> di metterti a riconciliare: senza quei movimenti metà
                delle fatture risulterà «da incassare» anche se è già stata pagata, e ti sembrerà che manchi qualcosa.
            </div>
            <ol class="g-ol">
                <li>Menu <strong>Controllo Finanziario → Movimenti bancari</strong>.</li>
                <li>In alto <span class="g-kbd">Importa movimenti</span> → popup <em>«Importa movimenti da CSV/XLSX»</em>.</li>
                <li>Compila (sotto) e <span class="g-kbd">Importa</span>.</li>
            </ol>
            <div class="g-callout g-ok">
                <strong>Nel caso normale fai solo 3 cose:</strong> scegli il <strong>Conto</strong>, carica il <strong>file</strong>, premi <strong>Importa</strong>. Appena scegli il conto, TrackFlow <strong>compila da solo</strong> formato e colonne con le impostazioni di quella banca. Gli altri campi servono solo se qualcosa non torna.
            </div>
            <p class="g-sub">I campi del popup</p>
            <ul class="g-list">
                <li><strong>Conto</strong> — la banca del file. <strong>Sceglilo per primo:</strong> precompila tutto il resto.</li>
                <li><strong>File CSV o XLSX</strong> — il file scaricato dalla banca.</li>
            </ul>
            <div class="g-callout g-info">
                <strong>Se il file non è quello di sempre:</strong> sotto il campo del file c'è
                <span class="g-kbd">Riconosci il formato dal file</span>. Caricalo e premilo: TrackFlow legge le prime
                righe e <strong>compila da solo</strong> separatore, decimale, formato data e i nomi delle colonne.
                Serve quando il tracciato non lo conosciamo — una banca nuova, o l'export della solita banca che è
                cambiato — cioè proprio quando i campi precompilati dal conto non tornano.
                <br><strong>Riempie il modulo e basta, non importa niente:</strong> quello che ha riconosciuto resta lì
                sotto i tuoi occhi, lo correggi se ha sbagliato, e l'import parte solo quando premi
                <span class="g-kbd">Importa</span>. Quindi provalo senza paura. Se dice che non ci è riuscito, compila i
                campi a mano come sempre.
            </div>
            <p class="g-sub" style="margin-top:.3rem">Riquadro «Formato file» <span class="g-muted">(come sono scritti numeri e date; precompilato)</span></p>
            <ul class="g-list">
                <li><strong>Separatore</strong> — divide le colonne: <span class="g-kbd">;</span> (InBank) o <span class="g-kbd">,</span> (Vivid).</li>
                <li><strong>Decimale</strong> — dei centesimi: <span class="g-kbd">,</span> (InBank) o <span class="g-kbd">.</span> (Vivid).</li>
                <li><strong>Migliaia</strong> — separatore delle migliaia; può essere vuoto.</li>
                <li><strong>Formato data</strong> — <span class="g-kbd">d/m/Y</span> (InBank) o <span class="g-kbd">d-m-Y</span> (Vivid).</li>
                <li><strong>Modalità importo</strong> — <em>Colonna unica con segno</em> (Vivid: negativo = uscita) oppure <em>Colonne Dare/Avere</em> (InBank: Avere = entrate, Dare = uscite).</li>
            </ul>
            <p class="g-sub" style="margin-top:.3rem">Riquadro «Mappatura colonne» <span class="g-muted">(il nome dell'intestazione, scritto identico al file; vuoto = ignora)</span></p>
            <ul class="g-list">
                <li><strong>Data contabile</strong> — la data del movimento (obbligatoria).</li>
                <li><strong>Data valuta</strong> — se presente (opzionale).</li>
                <li><strong>Importo</strong> — solo con «Colonna unica con segno».</li>
                <li><strong>Dare / Avere</strong> — solo con «Colonne Dare/Avere».</li>
                <li><strong>Descrizione</strong>, <strong>Controparte</strong>, <strong>Riferimento</strong> — opzionali.</li>
            </ul>
            <div class="g-callout g-info">
                <strong>Puoi ricaricare lo stesso file senza paura:</strong> i movimenti già presenti non vengono duplicati. La notifica finale dice <em>importati</em>, <em>duplicati saltati</em> e <em>scartati</em>. Se «importati» è 0 e ci sono molti «scartati», di solito hai scelto il conto sbagliato o il file non è quello giusto.
            </div>
            <div class="g-callout g-info">
                <strong>Righe che TrackFlow scarta da solo</strong> (finiscono fra gli <em>scartati</em>, è normale):
                le righe di saldo in fondo all'estratto InBank (<em>Saldo contabile</em>, <em>Disponibilità al</em>…) e i
                <strong>pre-addebiti</strong> InBank (<em>PRE-ADDEBITO E-COMMERCE…</em>, con data valuta «prenotata»). Un
                pre-addebito è un pagamento con carta non ancora contabilizzato: il file successivo lo riporta come
                <em>PAGAMENTO TRAMITE POS</em>, ed è quello che viene importato. Se lo importassimo subito, lo stesso
                pagamento comparirebbe due volte.
            </div>
        </div>

        {{-- Fase riconciliazione: intro --}}
        <div class="g-card">
            <p class="g-h">🔗 La fase di riconciliazione</p>
            <p>Quando hai <strong>emesso tutte le attive</strong>, <strong>registrato le spese su Fatture in Cloud</strong> e <strong>importato le passive</strong> da lì, e <strong>caricato i movimenti bancari</strong>, si «chiude il cerchio»: riconciliare vuol dire <strong>collegare ogni movimento al documento che gli corrisponde</strong> (una fattura incassata, una fattura d'acquisto pagata).</p>
            <div class="g-callout g-warn">Un movimento si collega solo a documenti dello <strong>stesso emittente</strong>: un bonifico arrivato su un conto di G8 Labs non può chiudere una fattura della P.IVA di Giorgio, e viceversa. Gli elenchi propongono solo i documenti compatibili e TrackFlow rifiuta gli abbinamenti sbagliati, anche quelli proposti dall'assistente.</div>
            <p class="g-sub">L'ordine giusto — prima i documenti, poi i movimenti sciolti:</p>
            <ol class="g-steps g-overview" style="margin-top:.3rem">
                <li><span class="g-num">6</span> Fatture <strong>attive</strong> → incassi (movimenti in <strong>entrata</strong>)</li>
                <li><span class="g-num">7</span> Fatture <strong>passive</strong> → pagamenti (movimenti in <strong>uscita</strong>)</li>
                <li><span class="g-num">8</span> <strong>Movimenti rimasti</strong> senza fattura → costi diretti, giroconti, commissioni…</li>
            </ol>
            <div class="g-callout g-ok">
                <strong>🪄 Parti da qui: «Auto-riconcilia».</strong> Nella pagina <strong>Movimenti bancari</strong>, in alto,
                clicca <span class="g-kbd">Auto-riconcilia</span> → <span class="g-kbd">Riconcilia</span>. TrackFlow aggancia
                da solo i movimenti col match <strong>sicuro</strong> (importo esatto e unico, o miglior candidato sopra
                soglia) — sia incassi sia pagamenti. Non crea abbinamenti dubbi: quello che non è certo lo lascia a te.
                Così arrivi alla revisione manuale (passi 6-7-8) con molto meno da fare. Lascia il toggle
                <em>«Includi valuta estera (fuzzy)»</em> attivo: sistema anche gli addebiti tipo AWS dove il cambio
                sfasa i centesimi.
            </div>
            <div class="g-callout g-warn">
                <strong>Perché quest'ordine:</strong> ogni riconciliazione «consuma» il movimento. Se ripulisci troppo presto i movimenti a mano — es. «Segna come costo» su un'uscita che pagava una fattura passiva — crei un <strong>doppione di costo</strong> e la fattura resta «Non pagata». Quindi: <strong>prima le fatture, poi il residuo</strong>.
            </div>
            <div class="g-callout g-info">
                ⚠️ <strong>Attenzione a un equivoco:</strong> le voci di menu <strong>«Riconc. fatture attive»</strong> e <strong>«Riconc. fatture passive»</strong> <u>non</u> servono a riconciliare — sono solo <strong>report di controllo</strong> da leggere ed esportare. Le riconciliazioni vere si fanno dalle tabelle <strong>Fatture</strong>, <strong>Fatture passive</strong> e <strong>Movimenti bancari</strong>.
            </div>
        </div>

        {{-- STEP 6 attive --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">6</span><p class="g-h">Riconcilia le fatture attive (incassi)</p></div>
            <p>Per ogni fattura emessa, quando è arrivato il bonifico la colleghi al movimento in entrata così diventa <strong>Pagata</strong>.</p>
            <ol class="g-ol">
                <li>Menu <strong>Fatture</strong>: guarda la colonna <strong>Incassata</strong>. Trova una fattura <em>Inviata</em> non incassata e clicca <span class="g-kbd">Registra incasso</span> (icona banconote, verde).</li>
                <li>La finestra propone i <strong>movimenti in entrata compatibili</strong> (pre-filtrati per data e importo). Spunta quello giusto — <strong>più di uno</strong> se l'incasso è a rate.</li>
                <li><span class="g-kbd">Registra incasso</span>. Se copre tutto → <strong>Pagata</strong> ✅; se copre in parte resta Inviata con il residuo.</li>
            </ol>
            <div class="g-callout g-info">Se il bonifico non compare tra i suggeriti, apri la fattura (<em>Visualizza</em>) e usa <span class="g-kbd">Riconcilia con movimento</span>: scegli il movimento a mano tra tutti quelli liberi, con importo libero. Stesso risultato.</div>
        </div>

        {{-- STEP 6b: da dove arrivano le fatture passive --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">6b</span><p class="g-h">Da dove arrivano le fatture passive</p></div>
            <p>Le fatture d'acquisto (quelle che <em>riceviamo</em> dai fornitori) <strong>non si inseriscono a
                mano</strong>: arrivano da sole da Fatture in Cloud. Ma arrivano <strong>solo quelle che su Fatture
                in Cloud risultano registrate</strong>, e registrarle è un lavoro tuo — il primo di tutti.</p>
            <div class="g-callout g-ok">
                <strong>La parte automatica.</strong> Ogni <strong>tre ore</strong> TrackFlow si collega a Fatture in
                Cloud e scarica le fatture d'acquisto e le note di credito <strong>registrate lì</strong>. Se un
                fornitore non l'abbiamo ancora in anagrafica, viene creato da solo con i dati che arrivano da Fatture
                in Cloud. Per queste non devi fare nulla: quando apri <strong>Controllo Finanziario → Fatture
                passive</strong>, le trovi già lì.
            </div>

            <p class="g-sub">⚠️ Prima di tutto: le «Spese da registrare» su Fatture in Cloud</p>
            <p>Una fattura che è <em>arrivata</em> su Fatture in Cloud ma che <strong>nessuno ha ancora
                registrato</strong> resta in sospeso lì: per Fatture in Cloud non è ancora una spesa, quindi
                TrackFlow non la vede e <strong>non te la importa</strong>. Non è un guasto e non è un ritardo:
                non arriverà <u>mai</u>, finché non la registri tu.</p>
            <div class="g-callout g-warn">
                <strong>Quindi si comincia da qui, prima di toccare le fatture passive in TrackFlow:</strong>
                <ol class="g-ol">
                    <li>Vai su <strong>Fatture in Cloud</strong>, sezione <strong>Spese da registrare</strong>.</li>
                    <li>Guarda l'elenco delle fatture passive <strong>ancora da registrare</strong>.</li>
                    <li><strong>Registrale tutte</strong>, una per una.</li>
                </ol>
                Da quel momento TrackFlow le importa: da sole entro tre ore, o subito col pulsante
                <span class="g-kbd">Importa da Fatture in Cloud</span> qui sotto. Se salti questo passaggio, poi in
                fase di riconciliazione ti trovi dei pagamenti in uscita che non riesci ad agganciare a niente — e la
                fattura che cerchi non è «sparita»: è ancora lì, da registrare.
            </div>
            <div class="g-callout g-info">
                <strong>🔍 Quella pagina si vede male: rimpicciolisci con lo zoom.</strong> Alla dimensione normale la
                sezione «Spese da registrare» mostra <strong>solo il totale</strong> e tiene nascoste le singole
                righe. Per farle comparire devi <strong>allargare la visualizzazione rimpicciolendo</strong>:
                <span class="g-kbd">⌘ −</span> su Mac, <span class="g-kbd">Ctrl −</span> su Windows, un paio di volte.
                Sembra il contrario di quello che serve, ma è così: più piccolo → ci sta più larghezza → compaiono
                le righe. <strong>Se vedi solo un totale, non hai ancora rimpicciolito abbastanza</strong> e rischi di
                concludere che non c'è niente da registrare. Per tornare come prima: <span class="g-kbd">⌘ 0</span>
                (o <span class="g-kbd">Ctrl 0</span>).
            </div>
            <p class="g-sub">Se ti serve subito, senza aspettare</p>
            <p>Capita: hai appena registrato una fattura su Fatture in Cloud e la vuoi qui adesso per riconciliare un
                pagamento. In quel caso c'è il pulsante.</p>
            <ol class="g-ol">
                <li>Menu <strong>Controllo Finanziario → Fatture passive</strong>.</li>
                <li>In alto a destra <span class="g-kbd">Importa da Fatture in Cloud</span>.</li>
                <li>I campi sono già compilati bene: premi <strong>Importa</strong> senza toccarli.</li>
            </ol>
            <div class="g-callout g-info">
                Premere il pulsante <strong>non crea doppioni</strong>: le fatture già presenti vengono riconosciute e
                aggiornate, non duplicate. Puoi cliccarlo tutte le volte che vuoi senza far danni.
            </div>
            <div class="g-callout g-warn">
                Se non arriva niente e il pulsante dà errore, quasi sempre il collegamento a Fatture in Cloud è da
                rifare: pagina <strong>Fatture in Cloud</strong> nel gruppo <em>Impostazioni</em>. Se non sai cosa
                fare lì, chiedi a Giorgio invece di provare: si tratta di ricollegare l'account.
            </div>
        </div>

        {{-- STEP 6c: fatture estere --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">6c</span><p class="g-h">🌍 Le fatture estere: queste NON arrivano da sole</p></div>
            <p>Paghiamo diversi fornitori <strong>esteri</strong>, quasi tutti software e servizi online:
                <em>Anthropic, Amazon Web Services, Tailscale, Meilisearch, QR.io, Descript…</em> Sono aziende fuori
                dall'Italia, quindi <strong>non passano dal sistema della fatturazione elettronica italiana</strong>:
                le loro fatture non finiscono su Fatture in Cloud, e di conseguenza <u>non arrivano in TrackFlow</u>
                con l'importazione automatica del passo 6b.</p>
            <div class="g-callout g-warn">
                <strong>Ecco perché ti riguarda:</strong> quando riconcilii i movimenti bancari trovi delle uscite —
                tipicamente pagamenti con carta verso siti stranieri — che <strong>non riesci ad agganciare a nessuna
                fattura</strong>, perché quella fattura in TrackFlow non c'è ancora. Non è un errore e non manca
                niente: va <strong>caricata prima</strong>. Poi il movimento si chiude normalmente.
            </div>
            <p class="g-sub">Dove trovi i PDF</p>
            <p>Ti serve il <strong>PDF della fattura</strong>, e quasi sempre è arrivato per email. Il posto giusto
                dove cercarlo è la casella <strong>amministrazione@g8labs.it</strong>: è un gruppo di Google Workspace
                in cui ci siete sia tu che Giorgio, quindi <strong>la vedi anche tu</strong>, non serve chiederla.</p>
            <p><strong>Cerca il nome del fornitore</strong> (per esempio <em>Anthropic</em>, <em>Tailscale</em>,
                <em>Meilisearch</em>): la fattura del mese di solito salta fuori come allegato PDF.</p>
            <div class="g-callout g-info">
                Se lì non c'è, può darsi che quel fornitore scriva alla casella personale di Giorgio: in quel caso
                chiedila a lui, non c'è modo per te di recuperarla da sola.
            </div>
            <p class="g-sub">Come si caricano</p>
            <ol class="g-ol">
                <li>Menu <strong>Controllo Finanziario → Fatture estere</strong>.</li>
                <li>Trascina i PDF nel riquadro <strong>«1. Carica i PDF»</strong>. Puoi caricarne <strong>più di uno
                    insieme</strong>.</li>
                <li>In alto <span class="g-kbd">Estrai dati dai PDF</span>. Ci mette qualche secondo per documento:
                    l'elaborazione va avanti da sola, aspetta che compaia la tabella.</li>
                <li>Nel riquadro <strong>«2. Rivedi i dati estratti»</strong> controlla riga per riga: fornitore,
                    <strong>paese del fornitore</strong>, data, numero, importi, conto.</li>
                <li>Quando è tutto giusto, <span class="g-kbd">Crea fatture passive</span>. Le fatture nascono in
                    <strong>Fatture passive</strong> con il <strong>PDF già allegato</strong> come giustificativo, e da
                    lì le riconcilii come tutte le altre (passo 7).</li>
            </ol>
            <div class="g-callout g-danger">
                <strong>⚠️ Il campo che fa quadrare la riconciliazione.</strong> Se la fattura è in <strong>dollari</strong>
                (o altra valuta), compare il campo <strong>«Importo EUR (cambio)»</strong>. TrackFlow lo calcola al
                cambio ufficiale del giorno della fattura, ma la <strong>carta addebita quasi sempre qualche centesimo
                di differenza</strong>. Guarda il movimento bancario e <strong>scrivi lì l'importo esatto che è uscito
                dal conto</strong>: se non lo fai, l'importo non coincide e la riconciliazione non si aggancia.
            </div>
            <div class="g-callout g-info">
                I dati li estrae l'intelligenza artificiale leggendo il PDF: <strong>quasi sempre azzecca, ma non è
                infallibile</strong>. Il passo 4 non è una formalità — controlla soprattutto <strong>importi e data</strong>
                prima di confermare. Dopo, correggere è più laborioso.
            </div>
            <div class="g-callout g-note">
                <strong>Sui doppioni:</strong> se ricarichi una fattura già inserita, TrackFlow la riconosce e la salta
                (te lo dice: «già presenti»). Il riconoscimento però funziona su <strong>fornitore + numero</strong>:
                se il campo <strong>Numero</strong> è rimasto <u>vuoto</u> perché sul PDF non c'era, il controllo non
                può scattare e la fattura verrebbe creata due volte. Se vedi il numero vuoto, compilalo tu.
            </div>
            <div class="g-callout g-warn">
                <strong>Il paese del fornitore non è un dettaglio.</strong> È quello che decide se la fattura è
                <strong>estera</strong> e quindi se finisce nell'elenco per l'esterometro che mandi ad Anna (passo 9).
                Guarda l'<strong>indirizzo di chi emette la fattura</strong>, non il prefisso della partita IVA:
                Anthropic, per esempio, fino a dicembre 2026 ha fatturato dagli <strong>Stati Uniti</strong> (Anthropic, PBC) pur
                indicando una partita IVA irlandese; ora fattura dall'<strong>Irlanda</strong> (Anthropic Ireland, Limited).
                Se il fornitore è italiano (Microsoft Srl, uno studio di Brescia…) scegli <strong>Italia</strong>: la
                fattura si carica lo stesso, ma non viene contata fra le estere.
            </div>
            <div class="g-callout g-info">
                <strong>Le integrazioni di Anna non sono fatture nuove.</strong> Per ogni fattura estera Anna emette un
                «documento integrativo» (con numeri tipo <em>16/UE</em>) che arriva su Fatture in Cloud col nome del
                fornitore estero. TrackFlow lo riconosce e <strong>lo attacca alla fattura estera che hai caricato</strong>:
                non compare fra le fatture passive, non va riconciliato e non conta come costo. Lo vedi aprendo la
                fattura estera, nel riquadro <strong>«Esterometro»</strong>.
                <br>Se Anna emette l'integrazione <strong>prima</strong> che tu abbia caricato la fattura estera, va bene
                lo stesso: in fondo all'<strong>Elenco fatture estere</strong> compare fra le «Integrazioni senza fattura
                estera» con il numero che le manca. Caricala da qui con quel numero e si collega da sola.
            </div>
        </div>

        {{-- STEP 7 passive --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">7</span><p class="g-h">Riconcilia le fatture passive (pagamenti)</p></div>
            <p>Stessa logica sui <strong>pagamenti ai fornitori</strong>: colleghi ogni fattura d'acquisto al movimento in <strong>uscita</strong> con cui l'hai pagata.</p>
            <ol class="g-ol">
                <li>Menu <strong>Controllo Finanziario → Fatture passive</strong>: colonne <strong>Pagamento</strong> e <strong>Riconciliata</strong>. Trova una «Non pagata» e clicca <span class="g-kbd">Segna pagata</span>.</li>
                <li>La finestra propone i <strong>movimenti in uscita compatibili</strong>. Spunta quello giusto — più di uno se a rate.</li>
                <li><span class="g-kbd">Segna pagata</span> → la fattura passiva diventa <strong>Pagata</strong> ✅.</li>
            </ol>
        </div>

        {{-- STEP 8 movimenti rimasti --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num">8</span><p class="g-h">Sistema i movimenti bancari rimasti</p></div>
            <p>Finite attive e passive, restano i movimenti in banca <strong>ancora senza un documento agganciato</strong>. Menu <strong>Movimenti bancari</strong>, filtro <strong>Riconciliato = No</strong>, e lavorali uno per uno.</p>
            <p>Per prima cosa prova <span class="g-kbd">Riconcilia</span>: se il movimento corrisponde a uno o più documenti già in TrackFlow, li trovi nell'elenco (puoi anche <strong>spuntarne più d'uno</strong> la cui somma torna con l'importo) e li agganci.</p>
            <p>Se invece <strong>non trovi nessuna fattura passiva</strong> che torni, non è un errore: quel movimento è probabilmente una delle cose qui sotto. Capisci quale, poi agisci.</p>

            <p class="g-sub">Che cos'è quel movimento? Le possibilità, in ordine:</p>

            <div class="g-callout g-note">
                <strong>1) È un giroconto</strong> — uno spostamento di soldi tra due <em>nostri</em> conti (es. da InBank a Vivid). Non è né un costo né un ricavo, quindi <strong>non serve nessuna fattura</strong>.<br>
                <strong>Come fare:</strong> <span class="g-kbd">Segna come giroconto</span> → scegli il <strong>movimento gemello</strong> (stesso importo, segno opposto, sull'altro conto).
            </div>

            <div class="g-callout g-info">
                <strong>2) È il pagamento di una fattura passiva che TrackFlow non ha.</strong> Una <strong>fattura passiva</strong> è una fattura che <em>noi</em> abbiamo ricevuto e pagato a un fornitore (hosting, software, servizi, acquisti…). TrackFlow le importa in automatico <strong>solo da Fatture in Cloud</strong>, e <strong>solo se lì risultano registrate</strong>. Quindi i motivi per cui in TrackFlow non c'è sono due: la fattura non è mai arrivata su Fatture in Cloud, <strong>oppure</strong> è arrivata ma è rimasta fra le <strong>«Spese da registrare»</strong> — e in quel caso esiste, basta registrarla (vedi passo <strong>6b</strong>). Prima di dare per mancante una fattura, controlla lì.
                <br><strong>Come fare — recupera la fattura del fornitore:</strong>
                <ul class="g-list">
                    <li>guarda nella <strong>tua email</strong>: spesso Giorgio te l'ha già inoltrata;</li>
                    <li>oppure <strong>chiedila a Giorgio</strong>.</li>
                </ul>
                Ottenuta la fattura, va <strong>registrata come fattura passiva</strong> e poi agganciata al movimento (se non sai come, chiedi a Giorgio). È importante recuperarla: così <strong>scarichiamo l'IVA</strong> e teniamo il dettaglio corretto.
            </div>

            <div class="g-callout g-info">
                <strong>3) È un F24 (tasse e contributi).</strong> Le uscite con causale <strong>«DELEGA F24»</strong> (o pagamenti all'Agenzia delle Entrate) non hanno una fattura: si chiudono come costo, allegando la <strong>quietanza</strong>, cioè il PDF che prova il versamento.
                <br><strong>Chi recupera la quietanza: Giorgio.</strong> Serve il suo accesso, quindi chiedila a lui: tu devi solo caricarla. Giorgio la trova in uno di questi due posti, secondo la causale del movimento:
                <ul class="g-list tight" style="margin-top:.4rem">
                    <li><strong>«DELEGA F24 INTERNET»</strong> — sul sito dell'<strong>Agenzia delle Entrate</strong>, operando per <strong>G8 Labs</strong>: <strong>Cassetto fiscale → Versamenti → F24</strong>. Compare qualche giorno dopo il pagamento;</li>
                    <li><strong>«DELEGA UNIFICATA F24»</strong> — nel <strong>sistema della banca</strong> (InBank), fra le deleghe F24 pagate.</li>
                </ul>
                <strong>Quando hai il PDF, caricalo così:</strong>
                <ol class="g-ol">
                    <li><strong>Movimenti bancari</strong> → sulla riga dell'F24 premi <span class="g-kbd">Modifica</span>.</li>
                    <li>In alto premi <span class="g-kbd">Riconcilia come costo (con PDF)</span>.</li>
                    <li>Scrivi una <strong>descrizione</strong> chiara (es. <em>F24 16/11/2026 - IVA terzo trimestre</em>), scegli il <strong>Conto</strong> e lascia l'importo proposto.</li>
                    <li>In <strong>Giustificativo</strong> carica la quietanza e conferma.</li>
                </ol>
                Il pulsante <span class="g-kbd">Segna come costo</span> dell'elenco chiude il movimento <strong>senza PDF</strong>, e dopo la quietanza non si può più aggiungere al costo: per gli F24 usa quello con il PDF. Se la quietanza non c'è ancora, lascia il movimento aperto.
                <br><strong>Quale Conto scegliere.</strong> Gli F24 più frequenti sono questi:
                <ul class="g-list tight" style="margin-top:.4rem">
                    <li><strong>Uno all'anno, molto grosso</strong> — le imposte dell'<strong>anno precedente</strong> → Conto <strong>«Imposte e tasse»</strong>;</li>
                    <li><strong>Uno ogni trimestre</strong> — la <strong>liquidazione IVA</strong> (il versamento periodico dell'IVA) → Conto <strong>«IVA»</strong>. Vanno su «IVA» anche l'<strong>acconto di dicembre</strong> e il <strong>saldo annuale di marzo</strong>;</li>
                    <li><strong>Uno a fine novembre</strong> — l'<strong>acconto IRES e IRAP</strong> → Conto <strong>«Imposte e tasse»</strong>;</li>
                    <li><strong>Uno al mese</strong> — ritenute e contributi sulla <strong>busta paga di Giorgio Giotto come amministratore</strong> → Conto <strong>«Imposte e tasse»</strong>;</li>
                    <li><strong>Uno per il pagamento di Annunziata</strong> (prestazione occasionale) — la ritenuta sul suo compenso → Conto <strong>«Imposte e tasse»</strong>. Per riconoscerlo, guarda la <strong>ricevuta di prestazione occasionale</strong> che Annunziata ha firmato quel mese: c'è scritto l'importo che va allo Stato, ed è quello dell'F24.</li>
                </ul>
                In pratica: <strong>solo i versamenti IVA</strong> vanno su «IVA», tutti gli altri su «Imposte e tasse». Dalla causale non si capisce di quale si tratti: guarda i <strong>codici tributo</strong> sulla quietanza. <strong>6031, 6032, 6033, 6035 e 6099</strong> sono IVA; <strong>1001</strong> con <strong>C10</strong> è la busta paga di Giorgio; <strong>1040</strong> è la ritenuta sui compensi; <strong>2001, 2002 e 2003</strong> sono IRES; <strong>3800, 3812 e 3813</strong> sono IRAP. Se il codice non è fra questi, <strong>chiedi a Giorgio</strong>.
                <br><strong>Per vedere a quale costo è collegato un F24 già chiuso:</strong> apri il movimento dall'elenco <strong>Movimenti bancari</strong> e premi il pulsante verde <span class="g-kbd">Riconciliazione</span> in alto: mostra il documento collegato (il costo, con il suo Conto e la descrizione) e il link per aprirlo.
            </div>

            <div class="g-callout g-info">
                <strong>4) È una busta paga / un compenso.</strong> Il bonifico ricorrente da <strong>1.500 €</strong> a <strong>Giorgio Giotto</strong> è il <strong>compenso amministratore</strong>; i pagamenti ai <strong>collaboratori esterni</strong> (prestazioni occasionali) sono la stessa famiglia. Si chiudono con <span class="g-kbd">Segna come costo</span>, Conto <strong>«Collaboratori»</strong>. Per il compenso di Giorgio metti come descrizione <strong>«Compenso amministratore [mese]»</strong> (es. <em>Compenso amministratore Giugno 2026</em>).
            </div>

            <div class="g-callout g-warn">
                <strong>5) È un rimborso spese a chi ha anticipato di tasca propria.</strong> Sono i bonifici (di solito a <strong>Giorgio</strong>) che <strong>restituiscono</strong> spese anticipate personalmente. <strong>NON si chiudono come costo</strong>: quelle spese sono già registrate altrove, quindi lo faresti diventare un <strong>doppione</strong>. Vanno invece <strong>riconciliati al documento «Rimborso spese» del mese</strong>:
                <ul class="g-list tight" style="margin-top:.4rem">
                    <li>sul movimento premi <span class="g-kbd">Riconcilia</span>, apri <em>«Oppure scegli manualmente»</em>, Tipo documento <strong>«Rimborso spese»</strong>, scegli quello del periodo e conferma;</li>
                    <li>la piccola <strong>commissione da −0,50 €</strong> abbinata al bonifico si chiude a parte con <span class="g-kbd">Segna come costo</span>, Conto <strong>«Commissioni bancarie»</strong>.</li>
                </ul>
                Se il <strong>documento «Rimborso spese» del mese non esiste ancora</strong>, va creato prima. Per le <strong>note spese dei km di Giorgio</strong> (i file Excel <em>«RIMB. Ago 2026.xlsx»</em> e simili) non serve compilarlo a mano:
                <ul class="g-list tight" style="margin-top:.4rem">
                    <li>menu <strong>Rimborsi spese</strong> → <span class="g-kbd">Importa note spese (Excel)</span>;</li>
                    <li>scegli <strong>di chi sono</strong> le note (Giorgio Giotto) e carica <strong>uno o più file</strong> insieme;</li>
                    <li>per ogni mese che manca TrackFlow crea il rimborso, con dentro il costo dei km e quello delle eventuali altre spese, e allega l'Excel. I mesi <strong>già presenti si saltano</strong>, quindi ricaricare un file già importato non fa danni.</li>
                </ul>
                Alla fine un riquadro dice cosa è stato creato, cosa saltato e cosa no. Un file viene rifiutato se il <strong>nome dice un mese e l'intestazione del foglio un altro</strong> (succede quando il modello si copia senza aggiornare la riga «HA EFFETTUATO NEL MESE DI…»), se è la nota di un'altra persona o se il totale non torna: va corretto l'Excel e ricaricato. Le <strong>altre spese</strong> della nota (non i km) finiscono con Conto <strong>«Altro»</strong>: controlla dal menu <strong>Costi</strong> se va cambiato.
                <br>Per un rimborso che non viene da una nota Excel, crealo a mano dal menu <strong>Rimborsi spese</strong> (se non sai come, chiedi a Giorgio).
            </div>

            <div class="g-callout g-danger">
                <strong>6) Ultima spiaggia — <span class="g-kbd">Segna come costo</span>.</strong> Solo per le <em>uscite</em> per cui davvero <strong>non esiste una fattura</strong> (piccole spese, commissioni, bolli). Crea al volo un costo dal movimento e lo chiude.
                <br><strong>⚠️ È l'ultima scelta, non la prima:</strong> un costo «secco» <strong>non scarica l'IVA</strong> e non porta il dettaglio dell'importo come farebbe una fattura passiva. Quindi, se una fattura può esistere (punto 2), <strong>recuperala</strong> invece di segnare come costo. Usa «Segna come costo» solo quando la fattura proprio non c'è.
            </div>

            <div class="g-callout g-warn">Sbagliato? Su un movimento già riconciliato c'è <span class="g-kbd">Annulla riconciliazione</span> per ripartire.</div>
            <div class="g-callout g-info"><strong>Controllo finale:</strong> quando la lista «Riconciliato = No» è vuota, il mese è chiuso. Puoi verificare il quadro dalle voci <strong>Riconc. fatture attive/passive</strong> (i report) ed esportarle.</div>
        </div>

        {{-- STEP 9 invio al commercialista --}}
        {{-- STEP 8b: cosa vuol dire segnare come costo --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">8b</span><p class="g-h">💸 «Segna come costo» non è gratis</p></div>
            <p>Quando un'uscita non ha una fattura dietro, la si chiude con <span class="g-kbd">Segna come costo</span>.
                È il gesto giusto in tanti casi, ma <strong>non è una scorciatoia per far sparire un movimento</strong>:
                ha un prezzo, e lo paga l'azienda.</p>
            <div class="g-callout g-danger">
                <strong>Senza fattura si perdono due cose:</strong>
                <ul class="g-list tight" style="margin-top:.5rem">
                    <li>l'<strong>IVA non si detrae</strong> — quel 22% resta a carico nostro invece di essere recuperato;</li>
                    <li>il costo spesso <strong>non è deducibile</strong> — non abbatte l'utile, quindi si pagano più imposte.</li>
                </ul>
                In pratica: la stessa spesa fatta con fattura costa all'azienda parecchio meno.
            </div>
            <p class="g-sub">La regola pratica</p>
            <div class="g-tablewrap">
                <table class="g-table">
                    <thead><tr><th>Importo</th><th>Cosa fare</th></tr></thead>
                    <tbody>
                        <tr>
                            <td class="name">Pochi euro <span class="g-muted">(caffè, bar, parcheggio)</span></td>
                            <td>Segna come costo senza pensarci. Rincorrere la fattura costerebbe più di quanto si recupera.</td>
                        </tr>
                        <tr>
                            <td class="name">Sopra i <strong>10–15 €</strong></td>
                            <td><strong>Fermati e ragiona.</strong> Esiste una fattura da farsi dare? Il fornitore la emette
                                se gliela chiedi? Se sì, meglio recuperarla che segnare un costo.</td>
                        </tr>
                        <tr>
                            <td class="name">Importi alti</td>
                            <td>Non segnare come costo di tua iniziativa: <strong>chiedi a Giorgio</strong>.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="g-callout g-info">
                Prima di segnare come costo, la domanda da farsi è sempre la stessa: <strong>«questa fattura esiste
                da qualche parte?»</strong> Se è un fornitore estero, quasi certamente sì — vedi il passo 6c, va
                caricata da <strong>Fatture estere</strong>. Se è un fornitore italiano, potrebbe arrivare su Fatture
                in Cloud entro poche ore (passo 6b): in quel caso conviene aspettare invece di segnare un costo che poi
                andrebbe disfatto.
            </div>
        </div>

        {{-- STEP 8c: abbonamenti --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num alt">8c</span><p class="g-h">🔁 Segna gli abbonamenti</p></div>
            <p>Alcune spese si rinnovano da sole <strong>ogni tre mesi o ogni anno</strong>: domini, hosting, licenze
                software. Se nessuno se ne ricorda, si pagano anche quando non servono più. Per questo TrackFlow tiene
                l'elenco degli <strong>abbonamenti</strong> (menu <strong>Controllo Finanziario → Abbonamenti</strong>)
                e <strong>una settimana prima di ogni rinnovo manda una mail</strong>, così c'è tempo per disdire. A chi
                arriva si decide in <strong>Impostazioni → Notifiche</strong>.</p>
            <p>Mentre sistemi i movimenti del mese, quando trovi una spesa di questo tipo:</p>
            <ol class="g-ol">
                <li>Sul movimento (menu <strong>Movimenti bancari</strong>) o sulla fattura passiva (menu
                    <strong>Fatture passive</strong>) premi <span class="g-kbd">Segna come abbonamento</span>.</li>
                <li>Se è il <strong>rinnovo</strong> di un abbonamento già in elenco, sceglilo nella prima tendina:
                    TrackFlow aggiorna la data del prossimo rinnovo e l'importo. Spesso lo trova da solo. Se invece è
                    un abbonamento <strong>nuovo</strong>, lascia la tendina vuota e scrivi un nome chiaro (per esempio
                    <em>«SiteGround — dominio esempio.it»</em>, non solo «SiteGround»).</li>
                <li>Scegli ogni quanto si rinnova: <strong>trimestrale</strong> o <strong>annuale</strong>. La data del
                    prossimo rinnovo la calcola TrackFlow dalla data della spesa.</li>
            </ol>
            <div class="g-callout g-info">
                <strong>Non sostituisce la riconciliazione.</strong> Una spesa si riconcilia come sempre (passi 7 e 8)
                <em>e in più</em> si segna come abbonamento: sono due cose diverse e si possono fare in qualsiasi
                ordine.
            </div>
            <div class="g-callout g-warn">
                <strong>I costi mensili non si segnano</strong> (AWS, Google Workspace, Claude, telefono…): un
                promemoria ogni mese diventerebbe una mail che nessuno legge. Se non sai ogni quanto si rinnova una
                spesa, guarda i mesi precedenti o chiedi a Giorgio.
            </div>
            <p class="g-muted">Lo può fare anche l'assistente AI: chiedigli per esempio «segna questo movimento come
                abbonamento annuale» e conferma la proposta. Se un rinnovo passa senza che nessuno segni la spesa,
                TrackFlow sposta comunque la data all'anno (o al trimestre) dopo, così il promemoria successivo parte lo
                stesso. Giorgio può anche vedere i rinnovi sul suo Google Calendar, dal pulsante
                <span class="g-kbd">Collega a Google Calendar</span> nella pagina Abbonamenti.</p>
        </div>

        <div class="g-card">
            <div class="g-head"><span class="g-num">9</span><p class="g-h">Invia la documentazione al commercialista (Anna Messa)</p></div>
            <p>Quando <strong>hai riconciliato tutto il mese</strong> (la lista «Riconciliato = No» è vuota), l'ultimo passo è mandare i documenti ad <strong>Anna Messa</strong>. Sono <strong>due invii separati</strong>: i report del gestionale e, a parte, le fatture della P.IVA di Giorgio.</p>

            <div class="g-block green">
                <p class="g-bt">📎 Mail 1 — i report del mese dal gestionale</p>
                <p style="margin-bottom:.4rem">Da ciascuna di queste pagine seleziona <strong>lo stesso mese che hai riconciliato</strong> e premi <span class="g-kbd">Esporta</span>:</p>
                <ol class="g-ol">
                    <li><strong>Riconc. fatture attive</strong> → esporta.</li>
                    <li><strong>Riconc. fatture passive</strong> → esporta.</li>
                    <li><strong>Registro acquisti</strong> → esporta.</li>
                    <li><strong>Prima nota</strong> → esporta.</li>
                    <li><strong>Elenco fatture estere</strong> → esporta. Contiene le fatture dei fornitori esteri del
                        periodo, ognuna col <strong>link al PDF</strong>: ad Anna servono per l'esterometro. La colonna
                        <strong>Integrazione</strong> dice quali ha già integrato lei.</li>
                </ol>
                <p style="margin-top:.5rem">Allega <strong>tutti e cinque</strong> i file a una mail e inviala ad <strong>Anna Messa</strong>.</p>
                <div class="g-callout g-info" style="margin-top:.6rem">
                    In ogni pagina il periodo si sceglie con i campi <strong>Dal</strong> e <strong>Al</strong>. Di norma è il
                    mese, ma se Anna chiede un recupero di più mesi (per esempio «tutte le estere da giugno») basta
                    allargare le date nell'<strong>Elenco fatture estere</strong> ed esportare.
                </div>
                <div class="g-callout g-note" style="margin-top:.6rem">
                    Se nell'elenco manca una fattura estera, o ce n'è una italiana, il motivo è quasi sempre il
                    <strong>paese del fornitore</strong>: si corregge da <strong>Fornitori</strong>, aprendo il fornitore e
                    cambiando il campo <strong>Paese</strong>. L'elenco si aggiorna da solo.
                </div>
            </div>

            <div class="g-block purple">
                <p class="g-bt">🧾 Mail 2 — le fatture della P.IVA di Giorgio (mail SEPARATA)</p>
                <ol class="g-ol">
                    <li>Nell'elenco <strong>Fatture</strong> apri quelle emesse nel mese ai clienti di <strong>Giorgio Giotto</strong> e scarica il <strong>PDF</strong> allegato.</li>
                    <li>Scarica anche i PDF delle <strong>eventuali note di credito</strong> emesse.</li>
                    <li>Invia questi PDF ad <strong>Anna Messa</strong> in una <strong>mail separata</strong> dalla prima.</li>
                </ol>
                <div class="g-callout g-note" style="margin-top:.6rem">
                    <strong>Perché serve:</strong> Anna vede su Fatture in Cloud solo i documenti di G8 Labs. Fatture e note di credito della P.IVA di Giorgio devono arrivarle da noi.
                </div>
            </div>

            <div class="g-callout g-warn"><strong>Usa sempre lo stesso mese</strong> in tutti gli export e per le fatture della P.IVA di Giorgio: il mese che hai appena riconciliato.</div>
        </div>

        {{-- E-commerce: corrispettivi --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num gray">🛒</span><p class="g-h">Gli incassi dell'e-commerce (corrispettivi)</p></div>
            <p>Menu <strong>Controllo Finanziario → Corrispettivi e-commerce</strong>: c'è una riga per ogni giorno con
                quanto ha incassato il negozio online. Sta sulla <strong>P.IVA personale di Giorgio</strong> (quella in
                forfettario).</p>

            <div class="g-callout g-ok">
                <strong>Non devi farci niente.</strong> Ogni notte alle <strong>2:30</strong> TrackFlow si collega a
                Shopify e riscrive i giorni da solo. Li trovi già lì: la pagina è da <strong>leggere</strong>, non da
                compilare.
            </div>

            <p class="g-sub">A cosa serve</p>
            <p>Il forfettario ha una <strong>soglia annua</strong>, e si calcola su <strong>fatture e vendite online
                    insieme</strong>: né TrackFlow né Shopify, da soli, vedono il totale. Per questo gli incassi del
                negozio stanno qui — e li ritrovi sommati alle fatture nella <strong>Dashboard finanziaria</strong>, che
                è la pagina dove si guarda quanto manca alla soglia.</p>
            <p>La soglia si conta <strong>per cassa</strong>: le fatture entrano nel mese in cui sono state
                <strong>pagate</strong> (campo <strong>Pagata il</strong>), non in quello in cui sono state emesse, e le note di
                credito rimborsate si sottraggono. Sotto la barra la dashboard mostra anche il <strong>fatturato dell'anno</strong>
                e quanto è <strong>ancora da incassare</strong>: servono a vedere in anticipo dove arriverà la soglia.</p>
            <ul class="g-list">
                <li><strong>Lordo</strong> — l'incassato del giorno, <strong>al lordo delle commissioni</strong> di
                    Shopify e Stripe: nel forfettario i costi non si deducono, quindi qui non si tolgono.</li>
                <li><strong>Resi</strong> — i rimborsi ai clienti di quel giorno.</li>
                <li><strong>Netto</strong> = Lordo − Resi. <strong>È questo</strong> che conta per la soglia.</li>
            </ul>

            <div class="g-callout g-warn">
                <strong>Non sono fatture e non si riconciliano.</strong> Il commercio elettronico non emette fattura né
                corrispettivi telematici: qui non c'è niente da emettere, da inviare o da agganciare a un movimento
                bancario. Non cercarli fra i documenti quando riconcili — non li troverai, ed è giusto così.
            </div>

            <p class="g-sub">Se un giorno manca o non torna</p>
            <p>Può succedere che la sincronizzazione notturna salti un giro (Shopify irraggiungibile, internet giù). In
                alto c'è <span class="g-kbd">Sincronizza da Shopify</span>: ti chiede <strong>quanti giorni</strong>
                risincronizzare e li riscrive fino a oggi. Premerlo due volte non fa danni, riscrive gli stessi numeri.
                La sincronizzazione parte dal <strong>5 dicembre 2026</strong>: i giorni precedenti vengono dal registro di
                Fiscozen, sono già inseriti e non vengono toccati, qualunque numero di giorni tu scelga.</p>
            <div class="g-callout g-info">
                <strong>Perché riscrive anche i giorni già fatti:</strong> un reso arriva <em>dopo</em> l'ordine, a volte
                di parecchi giorni. Risincronizzare corregge il giorno a cui il reso appartiene, invece di lasciare in
                giro un totale che non torna più. È anche il motivo per cui un numero di ieri può cambiare oggi: non è
                un errore.
            </div>

            <p class="g-sub">Le righe messe a mano</p>
            <p>Con <span class="g-kbd">Crea</span> si aggiunge una giornata a mano — serve solo per incassi che
                <strong>non passano da Shopify</strong>. Lascia il campo <strong>Origine</strong> su
                <strong>«Manuale»</strong>: così la sincronizzazione <strong>non la tocca mai</strong>. Se invece la
                marchi «Shopify», la prima sincronizzazione che passa su quel giorno <strong>cancella quello che hai
                    scritto</strong> e rimette i numeri del negozio.</p>

            <div class="g-callout g-note">
                <strong>Nel dubbio non correggere.</strong> Se un giorno ti sembra sbagliato, <strong>chiedi a
                    Giorgio</strong>: quasi sempre è un reso che deve ancora arrivare, e una riga sistemata a mano verrà
                comunque riscritta dalla sincronizzazione alla prossima passata.
            </div>
        </div>

        {{-- Preventivi: accettazione --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num gray">📝</span><p class="g-h">I preventivi: come si arriva ad «Accettato»</p></div>
            <p>Il preventivo si invia al cliente dal menu <strong>Preventivi</strong> → <span class="g-kbd">Invia al cliente</span>: i referenti ricevono un'email con un link, aprono il documento, lo <strong>firmano a mano sullo schermo</strong> e lo stato passa da solo ad <strong>Accettato</strong>. Se non rispondono, partono due solleciti automatici (dopo 5 e dopo 10 giorni).</p>
            <p class="g-sub">Quando il preventivo glielo mandi tu</p>
            <p><span class="g-kbd">Invia al cliente</span> funziona solo se il cliente ha dei <strong>referenti</strong>
                in anagrafica: sono loro a ricevere l'email col link. Di clienti così non ne abbiamo tanti, e per gli
                altri il preventivo esce <strong>a mano</strong> — <span class="g-kbd">Scarica il PDF</span> e lo mandi
                tu dalla tua posta.</p>
            <p>In quel caso, quando l'hai mandato, premi <span class="g-kbd">Segna come inviato a mano</span> e indica
                <strong>la data in cui è uscito davvero</strong>. Non parte nessuna email e nessun link di firma: il
                preventivo smette di essere una <strong>Bozza</strong> e passa a <strong>Inviato</strong>.</p>
            <div class="g-callout g-warn">
                <strong>Serve a questo:</strong> finché resta in bozza non puoi registrarne l'accettazione, e quindi non
                puoi nemmeno generarci la fattura — anche se il cliente te l'ha già rimandato firmato. Segnalo come
                inviato e il percorso normale si sblocca.
            </div>
            <p class="g-muted">Se quel cliente <em>ha</em> dei referenti, ricordati che da quel momento partono i
                solleciti automatici a 5 e 10 giorni, come per i preventivi inviati dall'app. Se non ne ha, non parte
                niente.</p>

            <p class="g-sub">Quando il cliente accetta ma non usa il link</p>
            <p>Capita spesso: il cliente risponde per email «autorizzato, procedi», oppure lo dice al telefono, oppure vuole firmare un foglio di carta. In quel caso <strong>non si aspetta la firma online</strong>, si registra l'accettazione:</p>
            <ol class="g-ol">
                <li>Menu <strong>Preventivi</strong> → apri il preventivo → <span class="g-kbd">Registra accettazione</span>.</li>
                <li>Indica <strong>come è arrivata</strong> (email, a voce, su carta), <strong>chi ha autorizzato</strong> e in che qualità, e la <strong>data</strong>.</li>
                <li><strong>Allega la prova</strong>: l'email salvata in PDF, o la foto del foglio. È quella che vale, non il pulsante.</li>
            </ol>
            <div class="g-callout g-info">Registrare l'accettazione <strong>ferma i solleciti</strong> e sblocca <span class="g-kbd">Genera fattura</span>. Resta scritto che l'accettazione l'ha inserita un admin e non l'ha firmata il cliente: sul documento e nel PDF compare come è arrivata, da chi e chi l'ha registrata.</div>
            <p class="g-sub">Se la formalizzazione arriva dopo</p>
            <p>Finché non c'è niente di firmato agli atti, il preventivo è segnato <strong>Da formalizzare</strong> — si vede nella colonna <em>Formalizzazione</em> dell'elenco e c'è il filtro omonimo per trovarli tutti. Quando torna il documento firmato su carta: <span class="g-kbd">Carica copia firmata</span>. Da quel momento è <strong>quella scansione</strong> la copia che fa fede, e il pulsante in alto cambia nome in <span class="g-kbd">Scarica la copia firmata</span>: premendolo esce lei, non il PDF generato da TrackFlow.</p>
            <p class="g-sub">Ritrovare i documenti mesi dopo</p>
            <p>Sulla scheda del preventivo, nel riquadro <strong>«Accettazione registrata»</strong>, ci sono i due
                documenti conservati — e <strong>si aprono cliccandoci sopra</strong>:</p>
            <ul class="g-list">
                <li><strong>Prova allegata</strong> → <em>«Apri il documento conservato»</em>: l'email o la foto che hai
                    allegato quando hai registrato l'accettazione.</li>
                <li><strong>Copia firmata su carta</strong> → <em>«Caricata — scaricala»</em>: la scansione firmata.
                    Se invece è rossa e dice <em>DA FORMALIZZARE</em>, quel documento non è ancora arrivato.</li>
            </ul>
            <p class="g-muted">La <strong>prova allegata</strong> la vede <strong>solo chi è admin</strong>: il cliente,
                dal suo link, non ci arriva. La <strong>copia firmata</strong> invece sì — è il suo stesso documento, ed
                è quella che scarica anche lui.</p>
            <div class="g-callout g-warn"><strong>Da non fare:</strong> registrare un'accettazione che il cliente non ha dato per iscritto o a voce, per «portarsi avanti». Se non c'è una prova da allegare, chiedi a Giorgio prima.</div>
            <p class="g-sub">Quando il lavoro è finito</p>
            <p>Sul preventivo accettato, a lavoro concluso, premi <span class="g-kbd">Segna come completato</span>. Da quel
                momento, finché non c'è una fattura collegata (<span class="g-kbd">Genera fattura</span> dal preventivo),
                il preventivo compare nella mail di fine mese fra le cose da fatturare.</p>
        </div>

        {{-- Nota di credito --}}
        <div class="g-card">
            <div class="g-head"><span class="g-num gray">↩</span><p class="g-h">Se serve stornare: nota di credito</p></div>
            <p>La nota di credito <strong>non</strong> si crea da un pulsante in TrackFlow: si emette su <strong>Fatture in Cloud</strong> e da lì viene importata. Il tuo compito è <strong>collegarla</strong> alla fattura che storna:</p>
            <ol class="g-ol">
                <li>Menu <strong>Fatture</strong> → trova la riga di tipo <strong>Nota di credito</strong>.</li>
                <li><span class="g-kbd">Collega a fattura</span> (icona catena).</li>
                <li>Scegli la <strong>fattura stornata</strong> dello stesso cliente e salva. L'importo da incassare cala (vedrai «stornata di € …»).</li>
            </ol>
        </div>

        {{-- Glossario stati --}}
        <div class="g-card">
            <p class="g-sub">Gli stati della fattura</p>
            <div class="g-status"><span class="g-badge gray">Bozza</span><span>appena generata, non ancora inviata. Modificabile liberamente.</span></div>
            <div class="g-status"><span class="g-badge amber">Inviata</span><span>emessa su Fatture in Cloud o inviata allo SdI, in attesa di incasso.</span></div>
            <div class="g-status"><span class="g-badge green">Pagata</span><span>incassata: movimento bancario collegato oppure, per i clienti di Giorgio Giotto, data «Pagata il» compilata.</span></div>
        </div>

        {{-- Cosa non si fa --}}
        <div class="g-card">
            <p class="g-sub">Cosa <u>non</u> si fa in TrackFlow</p>
            <ul class="g-list">
                <li><strong>Numerare la fattura</strong>: il numero lo dà Fatture in Cloud (G8 Labs) o TrackFlow al momento dell'invio (Giorgio Giotto). A mano solo per fatture emesse altrove.</li>
                <li><strong>Generare il PDF</strong> (G8 Labs): si scarica da Fatture in Cloud. Per Giorgio Giotto si allega da solo.</li>
                <li><strong>Trasmettere allo SDI</strong> le fatture di G8 Labs: dal pannello di Fatture in Cloud.</li>
                <li><strong>Creare la nota di credito</strong> di G8 Labs: si emette su Fatture in Cloud, in app si <em>collega</em> soltanto.</li>
            </ul>
        </div>

        <p class="g-foot">Dubbi su un caso particolare? Chiedi a Giorgio prima di inviare: una volta emessa, la fattura è ufficiale.</p>
