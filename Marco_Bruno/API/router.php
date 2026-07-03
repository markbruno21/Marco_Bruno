<?php
/**
 * =============================================================================
 * FILE: api/router.php
 * RUOLO: Router REST unificato per tutte le operazioni CRUD.
 * 
 * Questo file è il cuore dell'API backend. Riceve richieste HTTP
 * (GET/POST/PUT/DELETE) dal frontend, smista l'operazione al Repository
 * corretto e restituisce JSON.
 * 
 * ARCHITETTURA:
 *   - Pattern: Front Controller + Repository
 *   - Sicurezza: sessione + CSRF su operazioni di scrittura
 *   - Validazione: metodi statici delle classi Entity per dati a rischio
 * 
 * DIPENDENZE: SessionConfig, Database, tutti i Repository, Penalita, Risultato
 * =============================================================================
 */

// Formato risposta JSON standard
header("Content-Type: application/json; charset=UTF-8");

// ── LAYER SICUREZZA ───────────────────────────────────────────────────────────

require_once __DIR__ . '/../config/SessionConfig.php';
avviaSessioneSicura();
richiediLogin();

// CSRF solo su scrittura: GET è sola lettura, non modifica stato
$metodoRichiesta = $_SERVER['REQUEST_METHOD'];
if (in_array($metodoRichiesta, ['POST', 'PUT', 'DELETE'], true)) {
    richiediTokenCsrf();
}

// ── LAYER ROUTING ───────────────────────────────────────────────────────────

// Legge entità target dalla query string, dall'URL (?entity=team)

$entity = $_GET['entity'] ?? null;
if (!$entity) {
    echo json_encode(["errore" => "Devi specificare un'entità!"]);
    exit();
}

// ── LAYER DIPENDENZE ────────────────────────────────────────────────────────

require_once __DIR__ . '/../config/Database.php';

// Repository: ogni tabella ha il proprio, estende BaseRepository (Template Method)
require_once __DIR__ . '/../Repositories/TeamRepository.php';
require_once __DIR__ . '/../Repositories/CampionatoRepository.php';
require_once __DIR__ . '/../Repositories/PilotaRepository.php';
require_once __DIR__ . '/../Repositories/ClasseRepository.php';
require_once __DIR__ . '/../Repositories/FormatPunteggioRepository.php';
require_once __DIR__ . '/../Repositories/NumeroMacchinaRepository.php';
require_once __DIR__ . '/../Repositories/RoundRepository.php';
require_once __DIR__ . '/../Repositories/SessioneRepository.php';
require_once __DIR__ . '/../Repositories/PointsMapRepository.php';
require_once __DIR__ . '/../Repositories/RisultatoRepository.php';
require_once __DIR__ . '/../Repositories/PenalitaRepository.php';

// Entity con validazione business rules
require_once __DIR__ . '/../classes/Penalita.php';
require_once __DIR__ . '/../classes/Risultato.php';

// ── LAYER MAPEPATURE ────────────────────────────────────────────────────────

// Mappa entità associata al Repository: permette routing dinamico senza switch infinito
$mappa_repository = [
    "team"             => TeamRepository::class,
    "campionato"       => CampionatoRepository::class,
    "pilota"           => PilotaRepository::class,
    "classe"           => ClasseRepository::class,
    "format_punteggio" => FormatPunteggioRepository::class,
    "numero_macchina"  => NumeroMacchinaRepository::class,
    "round"            => RoundRepository::class,
    "sessione"         => SessioneRepository::class, //Su sessione però restituisce oggetti Sessione, non array associativi
    "points_map"       => PointsMapRepository::class, 
    "risultato"        => RisultatoRepository::class,
    "penalita"         => PenalitaRepository::class,
];

//Ci chiediamo se l'entità richiesta esista nella mappa. In caso negativo, diamo errore JSON e terminiamo lo script.
//Serve a prevenire richieste a entità inesistenti, che altrimenti genererebbero errori fatali.
if (!isset($mappa_repository[$entity])) {
    echo json_encode(["errore" => "Entità '$entity' non riconosciuta!"]);
    exit();
}

//Questa è la mappa per le classi Entity che hanno metodi statici di validazione. Serve a centralizzare la validazione dei dati prima di INSERT/UPDATE, senza dover istanziare l'oggetto completo.
$mappa_model = [
    "penalita"    => Penalita::class,
    "risultato"   => Risultato::class,
];

// ── LAYER ISTANZIAZIONE ─────────────────────────────────────────────────────

$database    = new Database();
$connessione = $database->getConnection();
$classe_repo = $mappa_repository[$entity];
$repo        = new $classe_repo($connessione); //Rappresenta l'istanza dinamica di un Repository.

// ── LAYER VALIDAZIONE ─────────────────────────────────────────────────────

/**
 * Valida i dati JSON tramite metodo statico delle Entity.
 * Questo permette di avere validazione centralizzata senza istanziare
 * l'oggetto completo: utile per operazioni veloci.
 */
function validaEOggetto($entity, $dati, $mappa_model) {
    //Consulta $mappa_model per vedere se l'entità richiesta ha una classe corrispondente che richiede validazione
    if (isset($mappa_model[$entity])) {
        //Se esiste, chiama il metodo statico validate() della classe corrispondente, passando i dati JSON decodificati. Se la validazione fallisce, lancia un'eccezione.
        $classe_model = $mappa_model[$entity];
        //Se la classe ha un metodo validate(), lo chiama. Questo permette di avere validazione centralizzata senza istanziare l'oggetto completo.
        if (method_exists($classe_model, 'validate')) {
            $classe_model::validate($dati);
        }
    }
}

// ── LAYER SMISTAMENTO HTTP ─────────────────────────────────────────────────
//Qui il router legge il tipo di azione HTTP (GET, POST, PUT, DELETE) e smista la richiesta al repository corretto, gestendo la validazione dei dati e restituendo una risposta JSON standardizzata.
$metodo = $_SERVER['REQUEST_METHOD'];

switch ($metodo) {

    // ── READ ──────────────────────────────────────────────────────────────
    case 'GET':
        //Lettura dell'URL 
        $richiesta_schema = $_GET['schema'] ?? null;
        //Se la query string contiene ?schema=true, restituisce lo schema della tabella per generare form dinamici nel frontend
        if ($richiesta_schema === 'true') {
            // Restituisce lo schema della tabella per generare form dinamici. Chiama la funzione getSchema() da BaseRepository
            $schema = $repo->getSchema();
            //Fornisce lo schema come JSON al frontend
            echo json_encode($schema);
            //interrompe l'esecuzione dello script dopo aver inviato la risposta
            exit();
        }
        //Questi sono i parametri che permettono al router di capire quale tipo di lettura fare.
        $id      = $_GET['id'] ?? null; //Prova a leggere l'ID dalla URL. Se l'utente non lo ha passato (quindi è indefinito), assegna alla variabile $id il valore null
        $fk_nome = $_GET['fk_nome'] ?? null; //legge il nome della chiave esterna con lo stesso procedimento 
        $fk_id   = $_GET['fk_id']   ?? null; // legge l'ID della chiave esterna 
        //Se l'utente ha passato un ID, restituisce il singolo record corrispondente. Se ha passato una chiave esterna, restituisce tutti i record figli. 
        //Altrimenti, restituisce tutti i record della tabella.
        if ($id) {
            // Richiesta al repository di un singolo record per ID. Se non trovato, restituisce un messaggio di errore.
            $riga = $repo->getRowById($id);
            echo json_encode($riga ?: ["errore" => "Nessun elemento trovato con ID $id"]);
            
        } elseif ($fk_nome && $fk_id) {
            //Se non c'è un ID primario ma ci sono i parametri FK, il router usa getRowsByForeignKey() 
            //Per ottenere l'elenco filtrato (es. tutti i round di un determinato campionato)
            $righe = $repo->getRowsByForeignKey($fk_nome, $fk_id);
            echo json_encode($righe);
            
        } else {
            // Assenza di filtri: restituisce tutti i record della tabella. Chiama getAllRows() del repository.
            $righe = $repo->getAllRows();
            echo json_encode($righe);
        }
        break;

    // ── DELETE ────────────────────────────────────────────────────────────
    case 'DELETE':
        //Legge l'ID dalla query string. Se non è presente, restituisce un errore JSON.
        $id = $_GET['id'] ?? null;
        if (!$id) {
            echo json_encode(["errore" => "Devi specificare un ID da cancellare!"]);
            break;
        }
        //Chiama il metodo deleteById() del repository per cancellare il record. Restituisce un messaggio di successo o errore in JSON.
        $cancellato = $repo->deleteById($id);
        //Restituisce un messaggio di successo o errore in JSON. 
        echo json_encode($cancellato 
            ? ["successo" => "Elemento con ID $id eliminato!"] // ? significa la condizione è vera
            : ["errore" => "Nessun elemento trovato con ID $id"] // : significa la condizione è falsa
        );
        break;

    // ── CREATE ────────────────────────────────────────────────────────────
    case 'POST':
        // Legge il JSON dal body della richiesta (questo avviene anche nel PUT)
        //php://input contiene il corpo della richiesta HTTP, che può essere letto solo una volta. 
        $json_ricevuto = file_get_contents("php://input");
        // Decodifica il JSON in un vettore associativo. Se il JSON non è valido, restituisce un errore.
        $dati = json_decode($json_ricevuto, true);
        //Se il JSON non è valido o non è un array, restituisce un errore JSON e interrompe l'esecuzione dello script.
        //Un controllo solo a livello di sviluppo. 
        if (!$dati || !is_array($dati)) {
            echo json_encode(["errore" => "Devi mandare un JSON valido!"]);
            break;
        }

        // Validazione business rules tramite Entity
        try {
            validaEOggetto($entity, $dati, $mappa_model);
        } catch (Exception $e) {
            //Se c'è una violazione delle regole di business, restituisce un errore JSON con il messaggio dell'eccezione e interrompe l'esecuzione dello script.
            echo json_encode(["errore" => $e->getMessage()]);
            break;
        }

        // Costruzione query INSERT dinamica. (Sarebbe bello spostare questo nel Repository) 
        $colonne          = array_keys($dati); // Ottiene i nomi delle colonne dai dati JSON. In pratica estrae i nomi dei campi (es: nome_team, modello)
        $lista_colonne    = implode(", ", $colonne); // Crea una stringa separata da virgole con i nomi delle colonne
        $lista_segnaposto = ":" . implode(", :", $colonne); //Crea i segnaposto di sicurezza per PDO. 
        $query = "INSERT INTO " . $repo->getTable() . " ($lista_colonne) VALUES ($lista_segnaposto)"; 
    
        $istruzione = $connessione->prepare($query);
        //Esegue la query con i dati JSON decodificati. 
        try {
            $istruzione->execute($dati);
            //qui ottiene l'ID dell'ultimo record inserito e lo restituisce al frontend insieme a un messaggio di successo in formato JSON.
            $nuovo_id = $connessione->lastInsertId();
            //LastInsertID lo troviamo in Database.php, che è il nostro wrapper PDO. Serve per ottenere l'ID dell'ultimo record inserito, utile per confermare l'inserimento al frontend.
            echo json_encode(["successo" => "Inserito con successo!", "id" => $nuovo_id]);
        } catch (PDOException $e) {
            echo json_encode(["errore" => "Errore nel database: " . $e->getMessage()]);
        }
        break;

    // ── UPDATE ─────────────────────────────────────────────────────────────
    case 'PUT':
        //Legge l'ID dalla query string. 
        $id = $_GET['id'] ?? null;
        //Anche qui se l'ID non è presente, restituisce un errore JSON e interrompe l'esecuzione.
        if (!$id) {
            echo json_encode(["errore" => "Devi specificare l'ID da aggiornare!"]);
            break;
        }
        //Legge il JSON dal body della richiesta.
        $json_ricevuto = file_get_contents("php://input");
        $dati = json_decode($json_ricevuto, true);

        if (!$dati || !is_array($dati)) {
            echo json_encode(["errore" => "Devi mandare un JSON valido!"]);
            break;
        }

        // Validazione business rules
        try {
            validaEOggetto($entity, $dati, $mappa_model);
        } catch (Exception $e) {
            echo json_encode(["errore" => $e->getMessage()]);
            break;
        }

        // Costruzione query UPDATE dinamica
        //Istanzia un vettore che contiene le coppie colonna=segnaposto per la query UPDATE. 
        //Esempio: ["nome_team = :nome_team", "modello = :modello"]
        $pezzi_set = [];
        //Ciclo su tutte le chiavi dell'array $dati (che rappresentano i nomi delle colonne) e costruisce la stringa per la query UPDATE.
        foreach (array_keys($dati) as $colonna) {
            //Crea una stringa per ogni colonna, in formato "colonna = :colonna", e la aggiunge al vettore $pezzi_set.
            //Il segnaposto evita SQL injection e permette di legare i valori in modo sicuro.
            $pezzi_set[] = "$colonna = :$colonna";
        }
        //implode unisce gli elementi di un vettore in una stringa. In pratica tutti i pezzi generati dal
        //foreach vengono uniti in una singola stringa separata da virgole, creando la clausola SET "nome_team = :nome_team, modello = :modello"
        $stringa_set = implode(", ", $pezzi_set);
        $query = "UPDATE " . $repo->getTable() . " SET $stringa_set WHERE " . $repo->getPrimaryKey() . " = :id";
        // Dopo aver costruito dinamicamente la stringa SQL nel ciclo precedente, il router "prepara" la query nel motore del database
        //Questo crea un Prepared Statement, un modello di query sicuro che separa il comando SQL dai dati reali, proteggendo il sistema dalle SQL Injection
        $istruzione = $connessione->prepare($query);
        //Poiché la query UPDATE termina con WHERE id_colonna = :id, dobbiamo assicurarci che l'array $dati contenga una chiave chiamata id col valore corretto
        $dati['id'] = $id;
        //Gestione errori DB
        try {
            //Viene inviato il comando al database. Passando l'intero array $dati, PDO associa ogni valore al rispettivo segnaposto (es. :nome_team, :modello, :id) in modo atomico e sicuro
            $istruzione->execute($dati);
            echo json_encode(["successo" => "Elemento con ID $id aggiornato!"]);
        } catch (PDOException $e) {
            //Viene violato un vincolo, come l'associazione di un pilota ad un team inesistente, o un vincolo di chiave esterna. 
            echo json_encode(["errore" => "Errore nel database: " . $e->getMessage()]);
        }
        break;
    //Questo default serve a catturare eventuali metodi HTTP non gestiti (come PATCH, OPTIONS, ecc.) e restituire un messaggio di errore in formato JSON. 
    //In pratica, se qualcuno prova a fare una richiesta con un metodo non previsto, il router impedisce l'operazione e informa l'utente che il metodo non è supportato.
    default:
        echo json_encode(["errore" => "Metodo $metodo non supportato!"]);
        break;
}