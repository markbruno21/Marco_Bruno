/**
 * =============================================================================
 * FILE: assets/JS/app2.js
 * RUOLO: Frontend SPA per gestione campionato.
 * 
 * Architettura: Single Page Application con Event Delegation.
 * Nessun framework esterno (vanilla JS), Bootstrap 5 per UI.
 * 
 * FUNZIONI PRINCIPALI:
 *   - Rendering dinamico tabelle da JSON
 *   - Gestione form CRUD con modale
 *   - Navigazione matrioska (Campionato → Round → Sessione → Risultato)
 *   - Visualizzazione classifiche e scenari matematici
 *   - Login/logout nella SPA
 * 
 * PATTERN: Event Delegation su document per tutti i click dinamici
 * =============================================================================
 */

// =============================================================================
// 1. CONFIGURAZIONE
// =============================================================================
//Punto di riferimento unico al backend: cambia solo qui se sposto i file
const BASE_URL = "../API/router.php";
const CALC_URL = "../API/routercalcolatore.php";
/**
 * Token CSRF corrente. Inizializzato da CSRF_TOKEN (iniettato da PHP in
 * index2.php se l'utente è già loggato al caricamento della pagina) e
 * aggiornato dopo un login eseguito da dentro la SPA.
 * Va sempre rimandato nell'header X-CSRF-Token per ogni POST/PUT/DELETE
 * verso router.php, altrimenti il backend rifiuta la richiesta.
 */
//Tradotto: Se la variabile globale CSRF_TOKEN è definita (iniettata da PHP), allora assegna il suo valore a csrfToken. 
//Altrimenti, assegna null. Questo serve a garantire che il frontend abbia sempre un token CSRF valido da inviare al backend per le richieste di modifica dati.
let csrfToken = (typeof CSRF_TOKEN !== "undefined") ? CSRF_TOKEN : null;

//Creo una mappa di etichette leggibili per le colonne del database, così da non mostrare nomi tecnici agli utenti.
const etichetteColonne = {
    "nome_championship": "CAMPIONATO", "numero_scarti": "SCARTI",
    "tipo_classe": "CLASSE", "nome_team": "SCUDERIA",
    "format": "FORMATO", "nome_circuito": "CIRCUITO",
    "ordine": "N° ROUND", "tipo_sessione": "TIPO SESSIONE",
    "completata": "COMPLETATA", "nome_cognome": "PILOTA",
    "numero_gara": "N° GARA", "modello": "MODELLO",
    "posizione": "POSIZIONE", "punti": "PUNTI",
    "status_gara": "STATUS", "posizione_arrivo": "ARRIVO",
    "punti_guadagnati": "PUNTI", "descrizione": "DESCRIZIONE",
    "scalo_punti": "PENALITÀ (pt)",
    "fk_id_team": "Scuderia", "fk_id_campionato": "Campionato",
    "fk_id_classe": "Classe", "fk_id_macchina": "Macchina",
    "fk_id_numero_macchina": "N° Macchina", "fk_id_format": "Formato Punti",
    "fk_id_round": "Round", "fk_id_sessione": "Sessione",
    "fk_id_sessione_padre": "Sessione Padre",
};
// Mappa delle FK verso le entità correlate e il campo da mostrare come etichetta
const mappaFkEntita = {
    "fk_id_team": { entity: "team", labelField: "nome_team" },
    "fk_id_campionato": { entity: "campionato", labelField: "nome_championship" },
    "fk_id_classe": { entity: "classe", labelField: "tipo_classe" },
    "fk_id_macchina": { entity: "numero_macchina", labelField: "numero_gara" },
    "fk_id_numero_macchina": { entity: "numero_macchina", labelField: "numero_gara" },
    "fk_id_format": { entity: "format_punteggio", labelField: "format" },
    "fk_id_round": { entity: "round", labelField: "nome_circuito" },
    "fk_id_sessione": { entity: "sessione", labelField: "tipo_sessione" },
    "fk_id_sessione_padre": { entity: "sessione", labelField: "tipo_sessione" },
};

// =============================================================================
// 2. STATO APPLICAZIONE
// =============================================================================

let entitaAttualePerAggiunta = "";
let idInModifica = null;
let storicoNavigazione = [];

// =============================================================================
// 3. UTILITÀ
// =============================================================================

/**
 * Sanificazione XSS: converte qualsiasi valore in testo sicuro per innerHTML.
 * @param {*} valore - Valore da sanificare
 * @returns {string} Testo HTML-safe
 */
function safe(valore) {
    //Controllo se il valore è null o undefined, in tal caso restituisco un trattino per indicare l'assenza di dati.
    if (valore === null || valore === undefined) return "—";
    //Creo un elemento div temporaneo (non visibile), assegno il valore come testo (non HTML) e poi leggo innerHTML per ottenere una versione sanificata.
    const div = document.createElement("div");
    // Imposto il contenuto del div come testo, così da convertire eventuali caratteri speciali in entità HTML sicure.
    //textContent: proprietà che imposta il testo puro, interpretando caratteri speciali come testo letterale.
    //String(valore): converte qualsiasi input in stringa (numeri, booleani, oggetti).
    div.textContent = String(valore);
    return div.innerHTML;
}

/**
 * Toast di feedback non invasivo in alto a destra.
 * @param {string} testo - Messaggio
 * @param {string} tipo - "success" | "danger" | "warning" | "info"
 */

function mostraFeedback(testo, tipo = "success") {
    // Recupero il contenitore dei toast dal DOM
    const container = document.getElementById("toast-container");
    // Creo un ID unico per il toast basato sul timestamp corrente. 
    const id = "toast-" + Date.now();
    // Inserisco il toast nel DOM usando insertAdjacentHTML per evitare di sovrascrivere eventuali toast esistenti
    container.insertAdjacentHTML("beforeend", `
        <div id="${id}" class="toast align-items-center text-bg-${tipo} border-0 show mb-2" role="alert">
            <div class="d-flex">
                <div class="toast-body">${safe(testo)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto"
                    data-bs-dismiss="toast"></button>
            </div>
        </div>`);
    // Dopo 3 secondi, rimuovo il toast dal DOM per evitare accumulo di elementi.
    setTimeout(() => document.getElementById(id)?.remove(), 3000);
}

/**
 * Wrapper HTTP universale per chiamate al backend.
 * Gestisce JSON, header CSRF, errori di rete.
 * 
 * @param {string} url - Endpoint
 * @param {Function} callback - Callback su risposta JSON
 * @param {string} metodo - GET | POST | PUT | DELETE
 * @param {Object|null} corpo - Payload JSON
 */

//La chiamata asincrona
function sendRequest(url, callback, metodo = "GET", corpo = null) {
    //Creo un oggetto opzioni per la fetch, impostando il metodo HTTP richiesto.
    const opzioni = { method: metodo };
    //Controllo se il corpo della richiesta non è nullo, in tal caso imposto l'header Content-Type a application/json e converto l'oggetto corpo in stringa JSON.
    if (corpo !== null) {
        opzioni.headers = { "Content-Type": "application/json" };
        opzioni.body = JSON.stringify(corpo);
    }
    //Controllo se il metodo non è GET e se il token CSRF è disponibile. In tal caso, aggiungo l'header X-CSRF-Token con il valore del token per proteggere la richiesta.
    if (metodo !== "GET" && csrfToken) {
        opzioni.headers = opzioni.headers || {};
        opzioni.headers["X-CSRF-Token"] = csrfToken;
    }
    //Eseguo la fetch con l'URL e le opzioni configurate. La fetch restituisce una Promise che risolve con la risposta HTTP.
    fetch(url, opzioni)
        //La risposta JSON viene convertita in oggetto JS
        .then(r => r.json())
        //chiama la callback con i dati JSON
        .then(dati => callback(dati))
        //gestisce errori di rete o JSON malformato
        .catch(err => {
            console.error(`[sendRequest] Errore su ${metodo} ${url}:`, err);
            document.getElementById("tabella-container").innerHTML =
                `<div class="alert alert-danger">Errore di rete. Controlla la console.</div>`;
        });
}

// =============================================================================
// 4. NAVIGAZIONE
// =============================================================================

/** Ricarica la vista corrente dopo INSERT/UPDATE/DELETE */
//Fallback=null significa che se non c'è una pagina nello storico, non faccio nulla.
function ricaricaPaginaAttuale(fallback = null) {
    //Prendo l'ultima pagina nello storico di navigazione (l'oggetto con nomeEntita, fkNome, fkId).
    //In pratica è l'ultimo elemento del vettore storicoNavigazione. Se lo storico è vuoto, paginaAttuale sarà undefined.
    const paginaAttuale = storicoNavigazione[storicoNavigazione.length - 1];
    //Se c'è una pagina nello storico, richiamo mostraDati con i parametri della pagina attuale.
    if (paginaAttuale) {
        mostraDati(paginaAttuale.nomeEntita, paginaAttuale.fkNome, paginaAttuale.fkId, true);
        //O mi chiedo: se non c'è una pagina nello storico, ma è stato passato un fallback (ad esempio "campionato"), allora mostro i dati della fallback.
    } else if (fallback) {
        mostraDati(fallback);
    }
}

/** Torna alla pagina precedente nello stack di navigazione */
function tornaIndietro() {
    //Verifico se ci sono almeno due pagine nello storico (l'ultima è quella attuale, la penultima è quella precedente). Se sì, rimuovo l'ultima e mostro la penultima.
    if (storicoNavigazione.length > 1) {
        //Rimuove e restituisce l'ultimo elemento del vettore
        storicoNavigazione.pop();
        //Prendo l'ultima pagina rimasta nello storico (ora è la penultima). Mostro i dati di quella pagina senza aggiungerla di nuovo allo storico (dalTastoIndietro=true).
        const precedente = storicoNavigazione[storicoNavigazione.length - 1];
        //Invoco mostraDati con i parametri della pagina precedente, impostando dalTastoIndietro a true per evitare di duplicare la pagina nello storico.
        mostraDati(precedente.nomeEntita, precedente.fkNome, precedente.fkId, true);
    }
}

// =============================================================================
// 5. READ — Visualizzazione tabella
// =============================================================================

/**
 * Carica e mostra i record di un'entità, con supporto filtro FK (navigazione).
 * 
 * @param {string} nomeEntita - Tabella da visualizzare
 * @param {string|null} fkNome - Nome colonna FK per filtro parent-child
 * @param {string|null} fkId - Valore FK del genitore
 * @param {boolean} dalTastoIndietro - Se true, non pusha nello storico
 */

function mostraDati(nomeEntita, fkNome = null, fkId = null, dalTastoIndietro = false) {
    //Se la funzione non è stata chiamata dal tasto "Indietro", allora aggiorno lo storico di navigazione.
    if (!dalTastoIndietro) {
        //A sto punto controllo se fkNome è null. Se sì, significa che sto visualizzando la radice (ad esempio "campionato"), quindi resetto lo storico a un array vuoto.
        if (fkNome === null) storicoNavigazione = [];
        //Aggiungo un oggetto con nomeEntita, fkNome e fkId allo storico di navigazione. Questo permette di ricordare la gerarchia di navigazione (ad esempio, campionato → round → sessione).
        //Push infatti permette di aggiungere un elemento alla fine del vettore storicoNavigazione.
        storicoNavigazione.push({ nomeEntita, fkNome, fkId });
    }
    // String.prototype.charAt(0): prendo il primo carattere della stringa
    // String.prototype.toUpperCase(): diventa maiuscolo
    // String.prototype.slice(1): dal secondo carattere in poi
    // Esempio: "campionato" → "C" + "ampionato" = "Campionato"
    const testoTitolo = "Lista " + nomeEntita.charAt(0).toUpperCase() + nomeEntita.slice(1);
    //Template literal (backtick `): interpolazione variabili con ${}.
    //Qui creo un bottone "Aggiungi" con classe Bootstrap. Il data-entity contiene il nome dell'entità corrente.
    const btnAggiungi = `<button class="btn btn-sm btn-success ms-3"
                            data-action="apri-modale" data-entity="${nomeEntita}">
                            + Aggiungi
                          </button>`;
    //mostra "Indietro" solo se c'è una pagina precedente
    const btnIndietro = storicoNavigazione.length > 1 
        ? `<button class="btn btn-sm btn-secondary me-3" data-action="indietro">⬅️ Indietro</button>`
        : "";
    // Element.prototype.innerHTML: inserisce HTML parsato nel DOM
    // Qui inseriamo HTML statico (safe), non dati utente
    document.getElementById("titolo-pagina").innerHTML = btnIndietro + testoTitolo + btnAggiungi;
    // Creo l'URL per la richiesta AJAX al backend. Se fkNome e fkId sono forniti, li aggiungo come parametri di query per filtrare i dati.
    /// BASE_URL è "../API/router.php" (definito sopra)
    // ?entity=... è un parametro GET
    let url = `${BASE_URL}?entity=${nomeEntita}`;
    if (fkNome && fkId) url += `&fk_nome=${fkNome}&fk_id=${fkId}`;
    //Prendo il contenitore dove si inserisce la tabella. 
    const container = document.getElementById("tabella-container");
    //In caso di caricamento lento, mostro un messaggio di caricamento. Questo viene sostituito dalla tabella quando i dati arrivano.
    container.innerHTML = `<div class="text-muted p-3">Caricamento...</div>`;
    //Faccio la richiesta al backend e passo una callback che disegna la tabella con i dati ricevuti. 
    //La funzione disegnaTabella si occupa di generare l'HTML della tabella e inserirlo nel contenitore.
    sendRequest(url, dati => disegnaTabella(dati, container, nomeEntita));
}

// =============================================================================
// 6. CREATE / UPDATE — Modale
// =============================================================================

/**
 * Apre modale di creazione con campi generati dallo schema DB.
 * Le FK diventano dropdown popolati via AJAX.
 * 
 * @param {string} nomeEntita - Entità da creare
 */

function apriModuloAggiungi(nomeEntita) {
    // Salvo l'entità corrente: serve quando premo "Salva"
    entitaAttualePerAggiunta = nomeEntita;
    //Azzero idInModifica: se è null, sappiamo che stiamo facendo INSERT (nuovo)
    // Se fosse valorizzato, sarebbe UPDATE (modifica esistente).
    idInModifica = null;
    //Qui si fa la richiesta asincrona della tabella
    // ?schema=true chiede la struttura, non i dati
    sendRequest(`${BASE_URL}?entity=${nomeEntita}&schema=true`, colonne => {
        //Il titolo della modale 
        document.getElementById("modale-titolo").innerText = "Aggiungi " + nomeEntita.toUpperCase();
        const contenitore = document.getElementById("modale-campi");
        contenitore.innerHTML = "";
        // Se sono in una pagina figlia (es. round di un campionato),  la FK del genitore è già nello storico
        const paginaAttuale = storicoNavigazione[storicoNavigazione.length - 1];
        const chiaveGenitore = paginaAttuale?.fkNome ?? null;
        const idGenitore = paginaAttuale?.fkId ?? null;
        // Cicliamo le colonne della tabella 
        colonne.forEach(colonna => {
            const nomeCampo = colonna.Field;
            const tipoCampo = colonna.Type;

            // Salta PK auto-increment. Non scriviamo la chiave, è poco User Friendly. 
            if (nomeCampo.startsWith("id_")) return;
            // Salta FK nullable non gestite nel form
            if (nomeCampo.startsWith("fk_") && colonna.Null === "YES") return;

            // Precompila FK genitore come campo nascosto
            //Se sono in una pagina figlia e questa colonna è la FK del genitore, la metto nascosta con il valore già impostato
            if (chiaveGenitore && nomeCampo === chiaveGenitore) {
                contenitore.innerHTML += `<input type="hidden" name="${nomeCampo}" value="${safe(idGenitore)}">`;
                return;
            }
            // Prendo l'etichetta italiana dal dizionario, o uso il nome maiuscolo
            const etichetta = etichetteColonne[nomeCampo] || nomeCampo.toUpperCase();
            //Se è una chiave esterna ed è nella mappa di cui sopra
            if (nomeCampo.startsWith("fk_") && mappaFkEntita[nomeCampo]) {
                // Creo il select con un option placeholder
                const info = mappaFkEntita[nomeCampo];
                contenitore.innerHTML += `
                    <div class="mb-3">
                        <label for="input-${nomeCampo}" class="form-label">${safe(etichetta)}</label>
                        <select name="${nomeCampo}" id="input-${nomeCampo}" class="form-select" required>
                            <option value="">Caricamento...</option>
                        </select>
                    </div>`;
                //Nuova richiesta AJAX per popolare le opzioni del select. L'URL include l'entità correlata (info.entity) per ottenere i dati da mostrare.
                sendRequest(`${BASE_URL}?entity=${info.entity}`, opzioni => {
                    const select = document.getElementById(`input-${nomeCampo}`);
                    //Sicurezza nel caso in cui non ci sia il select (ad esempio se l'utente chiude la modale prima che arrivi la risposta). In tal caso, esco dalla funzione senza fare nulla.
                    if (!select) return;
                    select.innerHTML = `<option value="">-- Seleziona --</option>`;
                    // Ciclo le opzioni ricevute dal backend e creo un option per ciascuna. Uso safe().
                    opzioni.forEach(opt => {
                        //Uso Object.keys() per trovare la chiave primaria (che inizia con "id_") della tabella correlata. 
                        // Questo permette di ottenere il valore corretto da usare come value dell'option.
                        const pkKey = Object.keys(opt).find(k => k.startsWith("id_"));
                        select.innerHTML += `<option value="${safe(opt[pkKey])}">${safe(opt[info.labelField])}</option>`;
                    });
                });

            } else {
                // ── Campo normale → input testo/numero ──
                const tipoInput = tipoCampo.includes("int") || tipoCampo.includes("float") ? "number" : "text";
                const step = tipoCampo.includes("float") ? 'step="0.5"' : "";
                //Creiamo l'input
                contenitore.innerHTML += `
                    <div class="mb-3">
                        <label for="input-${nomeCampo}" class="form-label">${safe(etichetta)}</label>
                        <input type="${tipoInput}" ${step} name="${nomeCampo}"
                               id="input-${nomeCampo}" class="form-control" required>
                    </div>`;
            }
        });

        document.getElementById("modale-aggiungi").showModal();
    });
}

/**
 * Salva nuovo record (POST) o aggiorna esistente (PUT).
 * Legge il form, costruisce JSON, invia al router.
 */
function salvaNuovaEntita() {
    const form = document.getElementById("form-aggiungi");
    const formData = new FormData(form);
    const corpo = {};
    formData.forEach((val, key) => { corpo[key] = val === "" ? null : val; });

    let url = `${BASE_URL}?entity=${entitaAttualePerAggiunta}`;
    let metodo = "POST";

    if (idInModifica !== null) {
        url += `&id=${idInModifica}`;
        metodo = "PUT";
    }

    sendRequest(url, risposta => {
        if (risposta.successo) {
            mostraFeedback(risposta.successo, "success");
            document.getElementById("modale-aggiungi").close();
            form.reset();
            idInModifica = null;
            ricaricaPaginaAttuale(entitaAttualePerAggiunta);
        } else {
            mostraFeedback("Errore: " + risposta.errore, "danger");
        }
    }, metodo, corpo);
}

/**
 * Prepara modale di modifica con valori esistenti.
 * Le FK non sono modificabili per coerenza referenziale.
 */
function modificaRiga(nomeEntita, valoreId) {
    // Salvo l'entità e l'ID: servono quando premo "Salva"
    // idInModifica != null → il router farà PUT invece di POST
    entitaAttualePerAggiunta = nomeEntita;
    idInModifica = valoreId;
    // Chiamo il server per leggere il record con questo ID
    // GET ?entity=X&id=Y → restituisce un oggetto con i campi
    sendRequest(`${BASE_URL}?entity=${nomeEntita}&id=${valoreId}`, datiVecchi => {
        //Cambio del titolo della modale per indicare che stiamo modificando un record esistente. Uso toUpperCase() per uniformità visiva.
        document.getElementById("modale-titolo").innerText = "Modifica " + nomeEntita.toUpperCase();
        //Pulisco il contenitore dei campi della modale prima di aggiungere i nuovi campi.
        const contenitore = document.getElementById("modale-campi");
        //Azzero il contenuto del contenitore per evitare che i campi della modale si accumulino ogni volta che si apre la modale di modifica.
        contenitore.innerHTML = "";
        // // Ciclo su tutte le proprietà dell'oggetto ricevuto
        // Object.keys() = array con i nomi dei campi (es. ["nome_team", "modello", ...])
        Object.keys(datiVecchi).forEach(nomeCampo => {
            // Salto la chiave primaria: ovviamente non si modifica mai
            if (nomeCampo.startsWith("id_")) return;
            //Neanche le FK ovviamente si modificano 
            if (nomeCampo.startsWith("fk_")) return; 
            // Prendo l'etichetta dal dizionario, o uso il nome maiuscolo
            const etichetta = etichetteColonne[nomeCampo] || nomeCampo.toUpperCase();
            // typeof = dice il tipo della variabile
            // Se è "number", input type="number", altrimenti type="text"
            const tipoInput = typeof datiVecchi[nomeCampo] === "number" ? "number" : "text";
            //// Creo l'input con il valore attuale precompilato
            // value="${...}" = metto il valore dentro l'input
            contenitore.innerHTML += `
                <div class="mb-3">
                    <label class="form-label">${safe(etichetta)}</label>
                    <input type="${tipoInput}" name="${nomeCampo}" class="form-control"
                           value="${safe(datiVecchi[nomeCampo])}" required>
                </div>`;
        });

        document.getElementById("modale-aggiungi").showModal();
    });
}

// =============================================================================
// 7. DELETE
// =============================================================================

function eliminaRiga(nomeEntita, valoreId) {
    // Elimina un record dopo conferma dell'utente.
    // Chiede conferma con confirm() (finestra del browser)
    if (!confirm("Eliminare questo elemento in modo definitivo?")) return;
    //Viene invocata la funzione sendRequest per inviare una richiesta DELETE al backend, passando l'entità e l'ID dell'elemento da eliminare. 
    // La risposta viene gestita con un callback che mostra un feedback all'utente e ricarica la pagina attuale.
    sendRequest(
        `${BASE_URL}?entity=${nomeEntita}&id=${valoreId}`,
        risposta => {
            if (risposta.successo) {
                mostraFeedback("Elemento eliminato.", "warning");
                ricaricaPaginaAttuale(nomeEntita);
            } else {
                mostraFeedback("Errore: " + risposta.errore, "danger");
            }
        },
        "DELETE" // Metodo HTTP: DELETE invece di GET
    );
}

// =============================================================================
// 8. RENDERING TABELLA
// =============================================================================

/**
 * Genera bottoni di esplorazione "matrioska" per navigazione gerarchica.
 * Usa attributi data-* per Event Delegation.
 */
function creaBottoneEsplora(nomeEntita, idRiga) {
    let bottoni = "";
    // Stringa vuota che riempirò con HTML
    // switch = controllo multiplo: confronto nomeEntita con vari casi
    switch (nomeEntita) {
        // Se sono su "campionato" per esempio mostro 3 bottoni
        case "campionato":
            bottoni += btn("outline-success", "📅 Round", { action: "esplora", targetEntity: "round", fkNome: "fk_id_campionato", fkId: idRiga });
            bottoni += btn("outline-warning", "🚗 Macchine", { action: "esplora", targetEntity: "numero_macchina", fkNome: "fk_id_campionato", fkId: idRiga });
            bottoni += btn("outline-info", "🏆 Classifica", { action: "classifica", id: idRiga });
            break;
        case "round":
            bottoni += btn("outline-success", "⏱️ Sessioni", { action: "esplora", targetEntity: "sessione", fkNome: "fk_id_round", fkId: idRiga });
            break;
        case "sessione":
            bottoni += btn("outline-info", "📊 Risultati", { action: "esplora", targetEntity: "risultato", fkNome: "fk_id_sessione", fkId: idRiga });
            bottoni += btn("outline-danger", "⚠️ Penalità", { action: "esplora", targetEntity: "penalita", fkNome: "fk_id_sessione", fkId: idRiga });
            break;
        case "team":
            bottoni += btn("outline-warning", "🚗 Macchine", { action: "esplora", targetEntity: "numero_macchina", fkNome: "fk_id_team", fkId: idRiga });
            break;
        case "numero_macchina":
            bottoni += btn("outline-primary", "🏎️ Piloti", { action: "esplora", targetEntity: "pilota", fkNome: "fk_id_macchina", fkId: idRiga });
            break;
        case "format_punteggio":
            bottoni += btn("outline-info", "🎯 Mappa Punti", { action: "esplora", targetEntity: "points_map", fkNome: "fk_id_format", fkId: idRiga });
            break;
    }
    return bottoni;
}

/** Crea bottone HTML con attributi data-* per Event Delegation */
function btn(stile, testo, dati) {
    //Creo la coppia chiave-valore per ogni proprietà dell'oggetto dati, trasformando le chiavi in formato data- e i valori in stringhe sicure.
    const attrs = Object.entries(dati)
    //Per ogni coppia [k, v], creo una stringa del tipo data-chiave="valore", dove la chiave è convertita in minuscolo e con trattini al posto delle maiuscole (es. targetEntity → data-target-entity). Il valore viene sanificato con safe() per evitare XSS.
        .map(([k, v]) => `data-${k.replace(/([A-Z])/g, "-$1").toLowerCase()}="${safe(v)}"`)
        //Unisco gli attributi con uno spazio 
        .join(" ");
    return `<button class="btn btn-sm btn-${stile} me-1" ${attrs}>${testo}</button>`;
}


/** Riceve JSON e costruisce tabella Bootstrap nel DOM */
// Riceve i dati dal server e costruisce la tabella HTML nel DOM.
// Ha anche l'obiettivo di nascondere colonne tecniche (id_*, fk_*) e aggiunge colonna Azioni.
function disegnaTabella(dati, container, nomeEntita) {
    //Qui verifichiamo se i dati ricevuti sono un array e se contiene almeno un elemento. 
    // Se non ci sono dati, mostriamo un messaggio informativo all'utente e usciamo dalla funzione senza tentare di costruire la tabella.
    if (!Array.isArray(dati) || dati.length === 0) {
        container.innerHTML = `<div class="alert alert-info">Nessun dato trovato.</div>`;
        return;
    }
    // Ottengo tutte le colonne dai dati (prendo le chiavi del primo oggetto)
    const tutteLeColonne = Object.keys(dati[0]);
    //Se una colonna inizia con "id_" o "fk_", la escludo dalla visualizzazione. 
    const colonneVisibili = tutteLeColonne.filter(c => !c.startsWith("id_") && !c.startsWith("fk_"));
    // La prima colonna è sempre la chiave primaria (anche se nascosta)
    // La uso per identificare la riga nelle azioni
    const pkColonna = tutteLeColonne[0];
    // .map() = trasforma ogni colonna in una cella <th>
    // Per ogni colonna visibile, creo <th>etichetta</th>
    const intestazioni = colonneVisibili
        .map(c => `<th>${etichetteColonne[c] || c.toUpperCase()}</th>`)
        // Unisco tutte le celle in una stringa
        .join("") + `<th class="text-end">AZIONI</th>`;
    //Per ogni oggetto creo una riga <tr> con le celle <td> corrispondenti. 
    const righe = dati.map(riga => {
        // Celle della riga: per ogni colonna visibile, prendo il valore
        const celle = colonneVisibili.map(c => `<td>${safe(riga[c])}</td>`).join("");
        const idRiga = riga[pkColonna];
        //creo la colonna "Azioni" con i bottoni di esplorazione, modifica ed eliminazione. I bottoni hanno attributi data-* per permettere l'Event Delegation.
        const azioni = `
            ${creaBottoneEsplora(nomeEntita, idRiga)}
            <button class="btn btn-sm btn-outline-primary me-1"
                data-action="modifica" data-entity="${nomeEntita}" data-id="${idRiga}">✏️</button>
            <button class="btn btn-sm btn-outline-danger"
                data-action="elimina"  data-entity="${nomeEntita}" data-id="${idRiga}">🗑️</button>`;
        //Questa è la riga completa della tabella. Uso template literal per interpolare le celle e le azioni. La classe "text-end" allinea a destra la colonna delle azioni.
        return `<tr>${celle}<td class="text-end">${azioni}</td></tr>`;
    }).join("");
    //thead + tbody
    container.innerHTML = `
        <table class="table table-hover align-middle shadow-sm bg-white rounded">
            <thead class="table-dark"><tr>${intestazioni}</tr></thead>
            <tbody>${righe}</tbody>
        </table>`;
}

// =============================================================================
// 9. CLASSIFICA + SCENARI MATEMATICI
// =============================================================================

/**
 * Mostra classifica e scenari matematici di clinching.
 * Riceve JSON unificato da routercalcolatore.php.
 * 
 * Struttura riga: numero_gara, pilota, team, totale_punti,
 * stato, distanza_dal_leader, punti_necessari, punti_max_rimanenti,
 * prossima_sessione, scenari_sessione[]
 */
function mostraClassifica(idCampionato) {
    // Cambio il titolo della pagina con bottone Indietro 
    document.getElementById("titolo-pagina").innerHTML =
        `<button class="btn btn-sm btn-secondary me-3" data-action="chiudi-classifica">⬅️ Indietro</button>
         🏆 Classifica Campionato`;

    const container = document.getElementById("tabella-container");
    container.innerHTML = `<div class="text-muted p-3">Caricamento...</div>`;
    
    // Chiamo il calcolatore con GET
    // Uso fetch diretto, non sendRequest, perché è solo lettura (no CSRF)
    fetch(`${CALC_URL}?id_campionato=${idCampionato}`)
        .then(r => r.json())
        .then(dati => {
            if (!Array.isArray(dati) || dati.length === 0) {
                container.innerHTML = `<div class="alert alert-info">Nessun dato disponibile.</div>`;
                return;
            }

            // ── Tabella classifica ──
            // i è l'indice della riga, parte da 0. Lo uso per la posizione in classifica (i + 1).
            const righeClassifica = dati.map((riga, i) => `
                <tr>
                    <td><strong>${i + 1}</strong></td>
                    <td>${safe(riga.numero_gara)}</td>
                    <td>${safe(riga.pilota)}</td>
                    <td>${safe(riga.team)}</td>
                    <td><strong>${safe(riga.totale_punti)}</strong></td>
                </tr>`).join("");
            
            // Creo la tabella HTML con intestazioni e righe. Uso classi Bootstrap per lo stile.
            const tabellaClassifica = `
                <table class="table table-hover align-middle shadow-sm bg-white rounded">
                    <thead class="table-dark">
                        <tr><th>POS.</th><th>N°</th><th>PILOTA</th><th>TEAM</th><th>PUNTI</th></tr>
                    </thead>
                    <tbody>${righeClassifica}</tbody>
                </table>`;

            // ── Scenari matematici ──
            // Per ogni pilota, calcolo lo stato e le condizioni
            const righeScenari = dati.map(riga => {
                
                // Stringa vuota per la classe CSS della riga, che dipende dallo stato del pilota. 
                // Ad esempio, se è matematicamente eliminato, la riga sarà "text-muted" (testo grigio). 
                // Se è in pareggio, sarà "text-info fw-bold" (testo azzurro e grassetto). 
                // Se è il leader, sarà solo "fw-bold" (grassetto).
                let cls = "";
                if (riga.stato === "Matematicamente Eliminato") cls = "text-muted";
                else if (riga.stato === "Pareggio") cls = "text-info fw-bold";
                else if (riga.distanza_dal_leader === 0) cls = "fw-bold";
                
                let testoStato = "";
                if (riga.stato === "Matematicamente Eliminato") {
                    testoStato = "❌ Matematicamente eliminato dal campionato";
                } else if (riga.stato === "Pareggio") {
                    testoStato = "🤝 Campionato in parità";
                } else if (riga.distanza_dal_leader === 0) {
                    testoStato = "🥇 Leader del campionato";
                } else {
                    testoStato = `A ${safe(riga.distanza_dal_leader)} pt dal leader`;
                }
                
                // La prossima sessione 
                let dettaglioScenari = "";
                
                // Scriviamo le stringhe di condizioni per ottenere il titolo. 
                // Se non ci sono condizioni, ritorna stringa vuota.
                const costruisciFraseCondizioni = (scenarioLimite) => {
                    if (!scenarioLimite.condizioni_avv || scenarioLimite.condizioni_avv.length === 0) {
                        return "";
                    }
                    const condizioni = scenarioLimite.condizioni_avv.map(a =>
                        `<strong>#${safe(a.numero_gara)} ${safe(a.pilota)}</strong> finisca al massimo ${safe(a.pos_max)}° posto`
                    );
                    if (condizioni.length === 1) return `, a patto che ${condizioni[0]}`;
                    const tutteTranneLultima = condizioni.slice(0, -1).join(", ");
                    const ultima = condizioni[condizioni.length - 1];
                    return `, a patto che ${tutteTranneLultima} e ${ultima}`;
                };

                // Trova l'ultimo scenario con punti > 0.
                // "Ultimo" = quello con meno punti, cioè la posizione più facile da ottenere.
                const trovaScenarioLimite = (scenari) => {
                    if (!Array.isArray(scenari) || scenari.length === 0) return null;
                    const conPunti = scenari.filter(s => s.punti_x > 0);
                    return conPunti.length > 0 ? conPunti[conPunti.length - 1] : null;
                };

                // CASO 1: Il pilota è il LEADER (distanza 0)
                if (riga.distanza_dal_leader === 0) {
                    
                    // Creo la frase "nella prossima Gara" o "nella prossima sessione"
                    const prossimaLabel = riga.prossima_sessione
                        ? `nella prossima ${safe(riga.prossima_sessione)}`
                        : "nella prossima sessione";

                    // Trovo lo scenario più facile (ultimo con punti > 0)
                    const scenarioLimite = trovaScenarioLimite(riga.scenari_sessione);

                    // Se non c'è scenario valido, non può ancora vincere
                    if (!scenarioLimite) {
                        dettaglioScenari = `
                            <div class="mt-1 small text-secondary">
                                📅 ${prossimaLabel.charAt(0).toUpperCase() + prossimaLabel.slice(1)}:
                                non può ancora clinchare il titolo.
                            </div>`;
                    } else {
                        // C'è scenario: costruisco la frase completa con condizioni avversari
                        const fraseCondizioni = costruisciFraseCondizioni(scenarioLimite);
                        dettaglioScenari = `
                            <div class="mt-1 small text-secondary">
                                📅 ${prossimaLabel.charAt(0).toUpperCase() + prossimaLabel.slice(1)}:
                                <strong>clincha il titolo</strong> arrivando almeno
                                <strong>${safe(scenarioLimite.pos_x)}° posto</strong>${fraseCondizioni}.
                            </div>`;
                    }

                // CASO 2: Il pilota è IN CORSA ma NON leader
                } else if (riga.stato === "In corsa per il titolo" && riga.distanza_dal_leader > 0) {
                    
                    // Stessa logica della label prossima sessione
                    const prossimaLabel = riga.prossima_sessione
                        ? `nella prossima ${safe(riga.prossima_sessione)}`
                        : "nella prossima sessione";

                    // Trovo lo scenario limite
                    const scenarioLimite = trovaScenarioLimite(riga.scenari_sessione);

                    // Se non c'è scenario, non può vincere
                    if (!scenarioLimite) {
                        dettaglioScenari = `
                            <div class="mt-1 small text-secondary">
                                📅 ${prossimaLabel.charAt(0).toUpperCase() + prossimaLabel.slice(1)}:
                                il pilota non può ancora vincere il titolo.
                            </div>`;
                    } else {
                        // C'è scenario: costruisco frase con condizioni
                        const fraseCondizioni = costruisciFraseCondizioni(scenarioLimite);
                        dettaglioScenari = `
                            <div class="mt-1 small text-secondary">
                                📅 ${prossimaLabel.charAt(0).toUpperCase() + prossimaLabel.slice(1)}:
                                gli basta un <strong>${safe(scenarioLimite.pos_x)}° posto</strong> per vincere il titolo${fraseCondizioni}.
                            </div>`;
                    }
                }

                // Restituisco la riga HTML completa dello scenario
                return `<li class="list-group-item ${cls}">
                            <strong>#${safe(riga.numero_gara)} ${safe(riga.pilota)}</strong>
                            — ${testoStato}
                            ${dettaglioScenari}
                        </li>`;
            }).join("");

            // Assemblo tutto nel container: tabella classifica + titolo scenari + lista scenari
            container.innerHTML = tabellaClassifica
                + `<h5 class="mt-4 mb-2">📊 Scenari matematici</h5>
                   <ul class="list-group">${righeScenari}</ul>`;

        })
        // Se la fetch fallisce (rete, server down, ecc.)
        .catch(() => {
            container.innerHTML = `<div class="alert alert-danger">Errore nel caricamento.</div>`;
        });
}

// =============================================================================
// 10. LOGIN / LOGOUT
// =============================================================================

function mostraModuloLogin() {
    document.getElementById("sidebar").classList.add("d-none");
    document.getElementById("titolo-pagina").innerHTML = "";
    document.getElementById("tabella-container").innerHTML = `
    <section class="row justify-content-center mt-5">
        <div class="col-sm-8 col-md-5 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="card-title text-center mb-4">🏁 Accedi al Pannello</h3>
                        <p id="login-errore" class="text-danger fw-bold mb-3" style="min-height:1.4em"></p>
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" id="login-username" class="form-control"
                                   placeholder="Nome utente" autocomplete="username">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" id="login-password" class="form-control"
                                   placeholder="Password" autocomplete="current-password">
                        </div>
                        <button class="btn btn-primary w-100" data-action="esegui-login">
                            Accedi
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
}

function mostraAppPrincipale(nomeUtente) {
    document.getElementById("utente-nome").textContent = nomeUtente;
    document.getElementById("sidebar").classList.remove("d-none");
    document.getElementById("titolo-pagina").innerHTML = "Benvenuto";
    document.getElementById("tabella-container").innerHTML =
        `<p class="text-muted">Seleziona una voce dal menu per visualizzare i dati.</p>`;
    storicoNavigazione = [];
}

// =============================================================================
// 11. EVENT DELEGATION — Unico ascoltatore per tutti i click
// =============================================================================

// Aggiungo UN SOLO listener su tutto il documento.
// Invece di mettere onclick su ogni bottone (che sarebbe lento e sporco),
// intercetto tutti i click e guardo chi è stato cliccato.
document.addEventListener("click", function(e) {
    
    // e.target = elemento effettivamente cliccato
    // .closest("[data-action]") = risalgo al più vicino con attributo data-action
    // Se non trovo nulla, esco.
    const bottone = e.target.closest("[data-action]");
    if (!bottone) return;

    // Leggo l'azione dal bottone cliccato
    const action = bottone.dataset.action;

    // Switch = controllo multiplo, più pulito di tanti if-else
    switch (action) {

        // ── LOGIN ──
        case "esegui-login": {
            
            // Leggo username e password dai campi input
            // ?. = optional chaining: se l'elemento non esiste, non crasha
            // ?? "" = se il valore è null/undefined, usa stringa vuota
            const username = document.getElementById("login-username")?.value ?? "";
            const password = document.getElementById("login-password")?.value ?? "";
            const erroreEl = document.getElementById("login-errore");

            // Controllo campi vuoti
            if (!username || !password) {
                erroreEl.textContent = "Inserisci username e password.";
                break;  // Esco dallo switch
            }

            // Creo FormData per inviare i dati (api_login2.php legge $_POST, non JSON)
            const pacco = new FormData();
            pacco.append("username_scritto", username);
            pacco.append("password_scritta", password);

            // Chiamata fetch al login
            fetch("../API/api_login2.php", { method: "POST", body: pacco })
                .then(function(r) {
                    return r.json();  // Converto risposta in JSON
                })
                .then(function(risposta) {
                    if (risposta.success) {
                        // Login riuscito: salvo il nuovo token CSRF
                        csrfToken = risposta.csrf_token;
                        // Mostro la dashboard
                        mostraAppPrincipale(risposta.utente);
                    } else {
                        // Login fallito: mostro errore
                        erroreEl.textContent = risposta.message;
                    }
                })
                .catch(function() {
                    // Errore di rete
                    erroreEl.textContent = "Errore di connessione al server.";
                });
            break;
        }

        case "mostra":
            document.querySelectorAll(".nav-btn").forEach(b => b.classList.remove("attivo"));
            bottone.classList.add("attivo");
            mostraDati(bottone.dataset.entity);
            break;

        case "indietro":
            tornaIndietro();
            break;

        case "chiudi-classifica":
            ricaricaPaginaAttuale();
            break;

        case "apri-modale":
            apriModuloAggiungi(bottone.dataset.entity);
            break;

        case "esplora":
            mostraDati(bottone.dataset.targetEntity, bottone.dataset.fkNome, bottone.dataset.fkId);
            break;

        case "classifica":
            mostraClassifica(bottone.dataset.id);
            break;

        case "modifica":
            modificaRiga(bottone.dataset.entity, bottone.dataset.id);
            break;

        case "elimina":
            eliminaRiga(bottone.dataset.entity, bottone.dataset.id);
            break;

        case "salva":
            salvaNuovaEntita();
            break;

        case "chiudi-modale":
            document.getElementById("modale-aggiungi").close();
            break;
    }
});

// =============================================================================
// 12. INIZIALIZZAZIONE
// =============================================================================
//UTENTE_LOGGATO è la variabile globale che viene impostata da PHP in index.php. 
if (UTENTE_LOGGATO) {
    mostraAppPrincipale(UTENTE_LOGGATO);
} else {
    mostraModuloLogin();
}