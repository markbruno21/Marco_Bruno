<?php
/**
 * =============================================================================
 * FILE: assets/index2.php
 * RUOLO: Unico punto di ingresso dell'applicazione (Single Page Application).
 * 
 * Questo file serve sempre lo stesso guscio HTML indipendentemente dallo
 * stato di autenticazione. PHP passa lo stato sessione a JavaScript tramite
 * variabili globali iniettate nel <head>.
 * 
 * Il frontend (app2.js) decide cosa renderizzare:
 *   - UTENTE_LOGGATO = null  → form di login
 *   - UTENTE_LOGGATO = "mario" → dashboard con sidebar
 * 
 * SICUREZZA:
 *   - CSRF_TOKEN iniettato solo se utente loggato
 *   - Token rigenerato da api_login2.php al login
 * =============================================================================
 */

require_once __DIR__ . '/../config/SessionConfig.php';
avviaSessioneSicura();

// Token CSRF: esiste solo se sessione attiva, altrimenti null
$tokenCsrfPerJs = !empty($_SESSION['utente_loggato']) ? generaTokenCsrf() : null;
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Campionato</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .sidebar {
            background: #212529;
            color: white;
            min-height: 100vh;
            position: sticky;
            top: 0;
        }
        .sidebar .nav-btn.attivo {
            background-color: rgba(255,255,255,0.15);
            border-color: rgba(255,255,255,0.4);
        }
        #toast-container {
            position: fixed;
            top: 1.2rem;
            right: 1.2rem;
            z-index: 9999;
        }
    </style>
    <!--
        Passaggio stato sessione da PHP a JavaScript.
        UTENTE_LOGGATO: null = login form, stringa = dashboard
        CSRF_TOKEN: stringa hex 64 caratteri per header X-CSRF-Token
    -->
    <script>
        const UTENTE_LOGGATO = <?= json_encode($_SESSION['utente_loggato'] ?? null) ?>;
        const CSRF_TOKEN     = <?= json_encode($tokenCsrfPerJs) ?>;
    </script>
</head>
<body>
 
<div class="container-fluid">
    <div class="row">
 
        <!-- SIDEBAR: nascosta di default, mostrata da JS dopo login -->
        <nav id="sidebar" class="col-md-3 col-lg-2 d-none sidebar p-3" aria-label="Navigazione principale">
            <h4 class="text-center mb-4">🏁 Pannello</h4>
            <div class="mb-3 text-center small text-white-50">
                👤 <span id="utente-nome"></span>
                <a href="/Marco_Bruno/Assets/SessionMgr.php" class="d-block text-danger mt-1 small">Esci</a>
            </div>
            <hr class="border-secondary mb-3">
            <div class="d-grid gap-2">
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="campionato">🏆 Campionati</button>
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="pilota">🏎️ Piloti</button>
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="team">👥 Team</button>
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="numero_macchina">🚗 Macchine</button>
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="classe">🏷️ Classi</button>
                <button class="btn btn-outline-light text-start nav-btn"
                    data-action="mostra" data-entity="format_punteggio">⚙️ Formati Punti</button>
            </div>
        </nav>
 
        <!-- AREA PRINCIPALE: JS inietta qui login form o dashboard -->
        <main class="col px-md-4 py-4">
            <div class="d-flex align-items-center pb-2 mb-3 border-bottom">
                <h1 id="titolo-pagina" class="h3 mb-0"></h1>
            </div>
            <div id="tabella-container" class="table-responsive"></div>
        </main>
 
    </div>
</div>
 
<!-- Toast di feedback -->
<div id="toast-container"></div>
 
<!-- Modale aggiunta/modifica -->
<dialog id="modale-aggiungi" class="p-4 rounded border-0 shadow-lg"
        style="min-width: 420px; max-width: 92vw;" aria-labelledby="modale-titolo">
    <h3 id="modale-titolo" class="mb-3">Aggiungi</h3>
    <form id="form-aggiungi" novalidate>
        <div id="modale-campi"></div>
        <hr>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-secondary"
                data-action="chiudi-modale">Annulla</button>
            <button type="button" class="btn btn-success"
                data-action="salva">💾 Salva</button>
        </div>
    </form>
</dialog>
 
<script src="/Marco_Bruno/Assets/JS/app2.js"></script>
</body>
</html>