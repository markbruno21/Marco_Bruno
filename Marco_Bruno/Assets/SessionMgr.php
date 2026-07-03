<?php
/**
 * =============================================================================
 * FILE: assets/SessionMgr.php
 * RUOLO: Distruttore sessione e redirect al login.
 * 
 * Chiamato dal link "Esci" nella sidebar. Svuota le variabili di sessione,
 * distrugge la sessione lato server e reindirizza a index2.php che troverà
 * UTENTE_LOGGATO = null e mostrerà il form di login.
 * =============================================================================
 */

require_once __DIR__ . '/../config/SessionConfig.php';
avviaSessioneSicura();
 
session_unset();    // Svuota $_SESSION
session_destroy();  // Elimina file sessione dal server
 
header("Location: /Marco_Bruno/Assets/index2.php");
exit();