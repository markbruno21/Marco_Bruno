<?php

header("Content-Type: application/json; charset=UTF-8");

// Sicurezza: sessione + login 

// Carico la configurazione della sessione (avvio, parametri sicuri)
require_once __DIR__ . '/../config/SessionConfig.php';
avviaSessioneSicura();

// Blocco subito chi non è loggato. 
// Nota: niente CSRF qui perché questo endpoint è solo GET (sola lettura).
richiediLogin();

// ============================================================
// RUOLO: Collettore di dati + assemblatore JSON.
// Non contiene matematica: tutta la logica è in ChampionshipCalculator.
// ============================================================

// ── Configurazione tie-breaker 

// Criterio di spareggio in caso di parità di punti:
// "posizioni" → vince chi ha più P1, poi P2, poi P3 ecc.
// "nessuno"   → parità pura, nessun criterio aggiuntivo

//Qui associo il criterio di spareggio alla variabile $tieBreaker. 
//Può essere modificato in futuro per permettere all'utente di scegliere il criterio preferito.
$tieBreaker = "posizioni";

// ── Lettura parametro obbligatorio 

// Leggo ?id_campionato= dalla URL e lo converto a intero
// (int) di null restituisce 0 → il controllo successivo lo blocca
// Se l'ID non è valido (0 o mancante): errore e stop
$id_campionato = (int)($_GET['id_campionato'] ?? 0);

// Se l'ID non è valido (0 o mancante): errore e stop
if (!$id_campionato) {
    echo json_encode(["errore" => "Devi specificare id_campionato!"]);
    exit();
}

require_once __DIR__ . '/../config/Database.php';                       // Connessione DB
require_once __DIR__ . '/../Repositories/RisultatoRepository.php';     // Classifica campionato
require_once __DIR__ . '/../Repositories/SessioneRepository.php';      // Sessioni rimanenti
require_once __DIR__ . '/../Services/ChampionshipCalculator.php';      // Motore matematico

// Apro la connessione PDO
$connessione = (new Database())->getConnection();

// ── STEP 1: Classifica attuale 
// Creo un oggetto RisultatoRepository per accedere ai dati dei risultati
$risulRepo  = new RisultatoRepository($connessione);

// Recupero la classifica sommando i punti per ogni macchina nel campionato,
// ordinata per totale_punti DESC (il leader è sempre $classifica[0])
$classifica = $risulRepo->getClassificaCampionato($id_campionato);

// Se non ci sono risultati nel campionato, restituisco array vuoto e stop
if (empty($classifica)) {
    echo json_encode([]);
    exit();
}

// Il leader è il primo elemento: i suoi punti sono il tetto da raggiungere
$puntiLeader = (float)$classifica[0]['totale_punti'];

// ── STEP 2: Conteggio posizioni per il tie-breaker 

// Struttura risultante: [ numero_gara => [ posizione => conteggio ] ]
// es. [ 7 => [ 1 => 3, 2 => 1 ] ] → macchina 7 ha 3 vittorie e 1 secondo posto
//Inizializzo il conteggio delle vittorie per ogni pilota come array vuoto.
$vittoriePerPilota = [];

if ($tieBreaker === "posizioni") {
    
    // Query: conta quante volte ogni macchina ha ottenuto ogni posizione,
    // filtrando solo le sessioni del campionato richiesto
    $stmtVitt = $connessione->prepare("
        SELECT nm.numero_gara, r.posizione_arrivo, COUNT(*) as volte
        FROM risultato r
        JOIN numero_macchina nm ON r.fk_id_numero_macchina = nm.id_numero_macchina
        JOIN sessione s ON r.fk_id_sessione = s.id_sessione
        JOIN round ro ON s.fk_id_round = ro.id_round
        WHERE ro.fk_id_campionato = :id
          AND r.posizione_arrivo IS NOT NULL
        GROUP BY nm.numero_gara, r.posizione_arrivo
    ");
    // Eseguo la query con il parametro del campionato specificato
    $stmtVitt->execute([':id' => $id_campionato]);

    // Popolo l'array associativo [ numero_gara ][ posizione ] = conteggio
    foreach ($stmtVitt->fetchAll(PDO::FETCH_ASSOC) as $v) {
        $vittoriePerPilota[(int)$v['numero_gara']][(int)$v['posizione_arrivo']] = (int)$v['volte'];
    }
}

// ── STEP 3: Sessioni rimanenti 

$sessioneRepo = new SessioneRepository($connessione);

// Recupero le sessioni con completata = 0, già come OGGETTI Sessione
// con il formato corretto risolto per nome (es. "Gara" → id del formato Gara)
$sessioniRimanenti = $sessioneRepo->getSessioniRimanentiByCampionato($id_campionato);

// ── STEP 4: Punti massimi per formato 

// Recupero il punteggio massimo di ogni formato (la prima posizione in classifica)
// es. [ 1 => 25.0, 2 => 15.0 ] → formato 1 dà max 25 pt, formato 2 max 15 pt
$stmt = $connessione->query(
    //Ricavo il punteggio massimo per ogni formato dalla tabella points_map, raggruppando per fk_id_format
    "SELECT fk_id_format, MAX(punti) as max_punti FROM points_map GROUP BY fk_id_format"
);
//Creo mappa associativa [ fk_id_format => max_punti ] 
$maxPuntiPerFormat = [];
//Popolo l'array associativo con i risultati della query. 
//Per ogni riga, uso fk_id_format come chiave e max_punti come valore, convertendo entrambi in interi e float rispettivamente.
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $maxPuntiPerFormat[(int)$r['fk_id_format']] = (float)$r['max_punti'];
}

// Istanzio il calcolatore passandogli la mappa dei punti massimi per formato
$calcolatore = new ChampionshipCalculator($maxPuntiPerFormat);

// Calcolo i punti massimi recuperabili sommando il massimo di ogni sessione rimanente
$puntiMaxRimanenti = $calcolatore->calcolaPuntiMassimiRimanenti($sessioniRimanenti);

// ── STEP 5: Prossima sessione e sua points_map 

// La prossima sessione è la prima del vettore (già ordinata per round.ordine)
// Se l'array è vuoto (campionato finito) rimane null
$prossimaSessione = !empty($sessioniRimanenti) ? $sessioniRimanenti[0] : null;

// Array [ posizione => punti ] per la prossima sessione, ordinato per punti DESC
// Serve a calcolaScenariProssimaSessione() per costruire le fasce
$pointsMapProssima = [];

if ($prossimaSessione !== null) {
    
    // Leggo la mappa punti del formato della prossima sessione
    $stmtMap = $connessione->prepare(
        "SELECT posizione, punti FROM points_map
         WHERE fk_id_format = :f
         ORDER BY punti DESC"
    );
    $stmtMap->execute([':f' => $prossimaSessione->getFkIdFormat()]);

    // Popolo l'array [ posizione => punti ]
    foreach ($stmtMap->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $pointsMapProssima[(int)$r['posizione']] = (float)$r['punti'];
    }
}

// ── STEP 6: Ciclo principale — calcolo per ogni pilota 

$risultati = [];

foreach ($classifica as $riga) {
    
    $puntiX      = (float)$riga['totale_punti'];      // Punti attuali di questo pilota
    $numeroGaraX = (int)$riga['numero_gara'];         // Numero macchina (identificatore)
    $distanza    = $puntiLeader - $puntiX;             // Quanti punti mancano al leader

    // Chiedo al calcolatore lo stato matematico di questo pilota
    // Restituisce: "Matematicamente Eliminato", "Pareggio", "In corsa per il titolo"
    $stato = $calcolatore->generaScenariCampionato($puntiX, $puntiLeader, $sessioniRimanenti);

    // ── Caso: pilota eliminato matematicamente 
    if ($stato === "Matematicamente Eliminato") {
        
        // Aggiungo la riga con scenari vuoti: non serve calcolare nulla
        $risultati[] = array_merge($riga, [
            'stato'               => $stato,
            'distanza_dal_leader' => $distanza,
            'punti_necessari'     => null,       // Non applicabile
            'punti_max_rimanenti' => $puntiMaxRimanenti,
            'scenari_sessione'    => [],          // Nessuno scenario
            'prossima_sessione'   => null,
        ]);
        continue; // Passo al prossimo pilota
    }

    // ── Caso: pareggio finale (sessioni finite, stesso punteggio del leader) ──
    if ($stato === "Pareggio") {
        
        $risultati[] = array_merge($riga, [
            'stato'               => "Pareggio",
            'distanza_dal_leader' => 0,
            'punti_necessari'     => null,
            'punti_max_rimanenti' => 0,
            'scenari_sessione'    => [],
            'prossima_sessione'   => null,
        ]);
        continue;
    }

    // ── Caso: pilota ancora in corsa — calcolo scenari 

    // Delego al ChampionshipCalculator il calcolo degli scenari della prossima sessione.
    // Restituisce un array di scenari: per ogni fascia di X, le condizioni
    // che gli avversari devono rispettare affinché X possa clinchare il titolo.
    $scenariSessione = $calcolatore->calcolaScenariProssimaSessione(
        $puntiX,            // Punti attuali di X
        $numeroGaraX,       // Identificatore di X
        $classifica,        // Tutta la classifica (serve per trovare gli avversari)
        $sessioniRimanenti, // Sessioni ancora da disputare
        $pointsMapProssima, // Mappa punti della prossima sessione
        $vittoriePerPilota, // Conteggio posizioni per il tie-breaker
        $tieBreaker         // Criterio di spareggio ("posizioni" o "nessuno")
    );

    // Assemblo la riga finale per questo pilota, fondendo i dati di classifica
    // con i dati calcolati
     
    $risultati[] = array_merge($riga, [
        'stato'               => $stato,
        'distanza_dal_leader' => $distanza,
        'punti_necessari'     => max(0, $distanza + 1), // Punti minimi per superare il leader
        'punti_max_rimanenti' => $puntiMaxRimanenti,
        'prossima_sessione'   => $prossimaSessione       // Nome della prossima sessione
                                    ? $prossimaSessione->getTipoSessione()
                                    : null,
        'scenari_sessione'    => $scenariSessione,       // Array degli scenari calcolati
    ]);
}

// ── Output finale 

// Serializzo l'intero array risultati in JSON e lo invio al frontend
echo json_encode($risultati);