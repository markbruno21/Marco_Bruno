<?php
/**
 * =============================================================================
 * FILE: api/api_login2.php
 * RUOLO: Endpoint autenticazione JSON compatibile con SPA.
 * 
 * Gestisce il login ricevendo credenziali via POST, verificando l'hash
 * bcrypt della password, rigenerando l'ID sessione (anti-fixation) e
 * restituendo token CSRF per le richieste successive.
 * 
 * SICUREZZA:
 *   - password_verify() per confronto hash bcrypt
 *   - Fallback a confronto diretto + rehashing automatico per migrazione
 *   - session_regenerate_id(true) per prevenire Session Fixation
 *   - Token CSRF generato e restituito al frontend
 * =============================================================================
 */

require_once __DIR__ . '/../config/SessionConfig.php';
//A differenza di un semplice session_start(), questa funzione imposta parametri di sicurezza avanzati prima di inizializzare la sessione
//È fondamentale che avvenga prima di qualsiasi output al browser
avviaSessioneSicura();

header("Content-Type: application/json; charset=UTF-8");
//Viene caricata la classe per la gestione della connessione al database. 
//I parametri di connessione sono isolati in un file separato per facilitare la manutenzione e migliorare la sicurezza
require_once __DIR__ . '/../config/Database.php';

// ── LETTURA CREDENZIALI ─────────────────────────────────────────────────────
//Si usa ?? per fornire un valore di default (stringa vuota) nel caso in cui le chiavi non siano presenti nell'array $_POST, evitando errori di "undefined index"
$nome_arrivato = $_POST['username_scritto'] ?? '';
$pass_arrivata = $_POST['password_scritta'] ?? '';
//Controllo della validità di input. Lo script non procede se i campi sono vuoti
if (empty($nome_arrivato) || empty($pass_arrivata)) {
    //il flag "success" è impostato a false per indicare al frontend che l'autenticazione non è riuscita, e viene fornito un messaggio chiaro all'utente
    echo json_encode(["success" => false, "message" => "Inserisci username e password."]);
    exit();
}

// ── RICERCA UTENTE ──────────────────────────────────────────────────────────

$connessione = (new Database())->getConnection();
//La query SQL utilizza un segnaposto (:nome) per prevenire SQL injection.
$query   = "SELECT * FROM utenti WHERE username = :nome";
$ricerca = $connessione->prepare($query);
$ricerca->bindParam(':nome', $nome_arrivato); //Qui leghiamo il nome inserito dall'utente al segnaposto 
$ricerca->execute();

$utente = $ricerca->fetch(PDO::FETCH_ASSOC);
//Credenziali errate se l'utente non esiste nel database. In tal caso, viene restituito un messaggio JSON chiaro al frontend
if (!$utente) {
    echo json_encode(["success" => false, "message" => "Credenziali errate."]);
    exit();
}

// ── VERIFICA PASSWORD ───────────────────────────────────────────────────────

$passwordNelDb = $utente['password']; //$Utente['password'] contiene l'hash bcrypt memorizzato nel database. Non è mai la password in chiaro.
$autenticato   = false;

// CASO 1: Password hashata con bcrypt (standard)
//Usiamo la nativa password_verify() di PHP per confrontare la password inserita dall'utente con l'hash memorizzato nel database.
if (password_verify($pass_arrivata, $passwordNelDb)) {
    $autenticato = true;
}
// CASO 2: Password in chiaro (migrazione non ancora avvenuta)
//Se la Password nel database non è hashata, facciamo un confronto diretto. Se corrisponde, impostiamo $autenticato a true e aggiorniamo l'hash a bcrypt per la prossima volta.
elseif ($pass_arrivata === $passwordNelDb) {
    $autenticato = true;
    
    // Aggiornamento automatico a bcrypt
    //Qui generiamo un nuovo hash bcrypt della password in chiaro e aggiorniamo il record nel database. 
    $nuovoHash = password_hash($pass_arrivata, PASSWORD_DEFAULT);
    //Aggiorniamo la password nel database con il nuovo hash bcrypt. 
    $aggiorna  = $connessione->prepare("UPDATE utenti SET password = :hash WHERE username = :nome");
    //Il metodo execute() esegue la query con i parametri forniti, sostituendo i segnaposto :hash e :nome con i valori reali
    $aggiorna->execute([':hash' => $nuovoHash, ':nome' => $nome_arrivato]);
}

// ── RISPOSTA ──────────────────────────────────────────────────────────────
//Controllo finale
if ($autenticato) {
    //Questa è la difesa principale contro il Session Fixation Attack
    //Invalida il vecchio ID di sessione (che un attaccante potrebbe conoscere) e ne assegna uno nuovo all'utente loggato
    session_regenerate_id(true);  
    // Imposta la variabile superglobale di sessione per indicare che l'utente è loggato. Questa variabile sarà controllata in altre parti dell'applicazione per autorizzare l'accesso.
    $_SESSION['utente_loggato'] = $nome_arrivato;
    //A questo punto, generiamo un token CSRF unico per la sessione dell'utente.
    $tokenCsrf = generaTokenCsrf();
    //Il server invia al frontend un oggetto JSON contenente il successo dell'operazione, il nome dell'utente e il token CSRF
    echo json_encode([
        "success"    => true,
        "utente"     => $nome_arrivato,
        "csrf_token" => $tokenCsrf,
    ]);
} else {
    echo json_encode(["success" => false, "message" => "Credenziali errate."]);
}