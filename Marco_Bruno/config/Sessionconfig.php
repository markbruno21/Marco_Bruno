<?php
/**
 * =============================================================================
 * FILE: config/SessionConfig.php
 * RUOLO: Configurazione centralizzata sicurezza sessione.
 * 
 * Tutti i file che usano sessioni (index2, api_login2, router, 
 * routercalcolatore, SessionMgr) chiamano avviaSessioneSicura() invece
 * di ripetere session_start() con parametri sparsi.
 * 
 * SICUREZZA:
 *   - cookie_httponly: JS non legge il cookie (anti-XSS)
 *   - cookie_samesite=Strict: no cross-site requests (anti-CSRF base)
 *   - cookie_secure=false: XAMPP locale HTTP (cambiare in produzione)
 * =============================================================================
 */

//Questa funzione sostituisce il semplice session_start() standard, configurando i parametri del cookie di sessione per neutralizzare diversi attacchi web
function avviaSessioneSicura(): void {
    // Se la sessione è già attiva, non fare nulla (evita warning)
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_start([
        // Il cookie di sessione scadrà non appena l'utente chiuderà il browser
        // È una misura di sicurezza per evitare che sessioni rimangano aperte indefinitamente su computer condivisi.
        'cookie_lifetime' => 0,        
        // Il percorso del cookie è impostato alla root del dominio, rendendolo disponibile a tutte le pagine dell'applicazione
        'cookie_path'     => '/', 
        //Questa è la difesa principale contro gli attacchi XSS (Cross-Site Scripting)
        //Impedisce a qualsiasi script JavaScript (anche malevolo) di leggere il contenuto del cookie di sessione tramite document.cookie.
        'cookie_httponly' => true,
        //rotezione fondamentale contro il CSRF
        // Indica al browser di inviare il cookie di sessione solo se la richiesta proviene dallo stesso sito,
        'cookie_samesite' => 'Strict',
        // In un ambiente reale (HTTPS) andrebbe impostato su true. Lo teniamo false solo perché stiamo lavorando in locale con XAMPP su protocollo HTTP
        'cookie_secure'   => false,    
    ]);
}

/** Blocca accesso se utente non loggato. Risponde 401 JSON. */
function richiediLogin(): void {
    //Verifica se nella superglobale $_SESSION è presente la chiave impostata durante il login
    if (empty($_SESSION['utente_loggato'])) {
        http_response_code(401);
        echo json_encode(["errore" => "Devi effettuare il login."]);
        exit();
    }
}

/** Genera token CSRF imprevedibile (32 byte → hex 64 caratteri) */
//Il token CSRF serve a validare che una richiesta di modifica dati sia legittima e non "falsificata"
function generaTokenCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    //Il token viene salvato sul server. Verrà inviato al frontend solo durante il login, affinché app2.js possa memorizzarlo e riutilizzarlo
    return $_SESSION['csrf_token'];
}

/** Verifica token CSRF con hash_equals() (anti timing attack) */
//Validazione delle operazioni di scrittura
function richiediTokenCsrf(): void {
    //Recupera il token che il frontend ha inserito nell'header della richiesta AJAX
    //In PHP gli header personalizzati vengono letti tramite la superglobale $_SERVER aggiungendo il prefisso HTTP_ e convertendo i trattini in underscore
    $tokenInviato  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $tokenSessione = $_SESSION['csrf_token'] ?? '';
    //Controlla se il server ha un token in memoria, se il frontend ha effettivamente inviato il token 
    //E se i due token corrispondono usando hash_equals() per prevenire attacchi di timing. 
    if (empty($tokenSessione) || empty($tokenInviato) || !hash_equals($tokenSessione, $tokenInviato)) {
        http_response_code(403);
        echo json_encode(["errore" => "Token CSRF mancante o non valido."]);
        exit();
    }
}