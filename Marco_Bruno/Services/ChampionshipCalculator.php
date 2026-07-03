<?php
/**
 * ChampionshipCalculator.php
 * 
 * SERVIZIO DI BUSINESS LOGIC — Motore matematico per il calcolo delle classifiche
 * e degli scenari di clinching del titolo.
 * 
 * RUOLO: Questa classe rappresenta il cuore computazionale dell'applicazione.
 * Non accede direttamente al database, ma riceve i dati già estratti dai
 * Repository e applica algoritmi di calcolo per determinare:
 *   1. La classifica aggiornata di un campionato
 *   2. Lo stato matematico di ogni pilota (in corsa, eliminato, pareggio)
 *   3. I punti massimi ancora recuperabili
 *   4. Gli scenari di clinching sulla prossima sessione
 * 
 * DIPENDENZE: Riceve in ingresso oggetti Sessione (dal SessioneRepository),
 * array associativi di classifica (dal RisultatoRepository), e la mappa punti
 * per formato (dal database, passata dal controller).
 * 
 * DESIGN PATTERN: Service — incapsula la logica di business complessa separandola
 * dall'accesso ai dati (Repository) e dalla presentazione (Frontend).
 */

class ChampionshipCalculator {

    /**
     * Mappa dei punti massimi per formato di punteggio.
     * Array [id_format => punti_max] precalcolato dal controller.
     */
    private array $maxPuntiPerFormat;

    public function __construct(array $maxPuntiPerFormat) {
        // Riceve una mappa con i punti massimi per ogni formato di punteggio
        // Es: [1 => 10, 2 => 12, 3 => 25] (ID formato => punti max)
        $this->maxPuntiPerFormat = $maxPuntiPerFormat;
    }

    // ── Calcolo punti massimi rimanenti ─────────────────────────────────────

    /**
     * Somma i punti massimi recuperabili da tutte le sessioni rimanenti.
     * Per ogni sessione, legge il formato e cerca il punteggio massimo
     * corrispondente nella mappa precalcolata: Questa funzione cicla sulle sessioni non ancora disputate, legge il loro formato (es. "Gara" o "Qualifica") e somma il punteggio massimo disponibile per ciascuna
        * È la base per stabilire il "tetto massimo" raggiungibile da ogni pilota
     * 
     * 
     * @param Sessione[] $sessioni Array di oggetti Sessione
     * @return float Punti totali massimi ancora disponibili
     */
    public function calcolaPuntiMassimiRimanenti(array $sessioni): float {
        // Inizializzo il totale a 0.0 (float per precisione matematica)
        $totale = 0.0;
        
        // Scorro ogni sessione rimanente
        foreach ($sessioni as $sessione) {
            // Estraggo l'ID del formato di punteggio di questa sessione
            $idFormat = $sessione->getFkIdFormat();
            
            // Aggiungo al totale il punteggio massimo per questo formato
            // ?? 0.0 significa: se la chiave non esiste, usa 0.0 come default
            $totale  += $this->maxPuntiPerFormat[$idFormat] ?? 0.0;
        } 
        
        // Ritorno la somma totale dei punti massimi di tutte le sessioni rimanenti
        return $totale;
    }

    /**
     * Calcola i punti massimi delle sessioni FUTURE (esclude la prossima).
     * Usato per determinare se un pilota può essere matematicamente eliminato
     * dopo il risultato della prossima sessione.
     */
    public function calcolaPuntiMassimiSessioniFuture(array $sessioniRimanenti): float {
        // array_slice($arr, 1) estrae TUTTI gli elementi a partire dall'indice 1 (quindi esclude il primo)
        // Se avevamo [sessione0, sessione1, sessione2], ora ho [sessione1, sessione2]
        // Questo perché voglio escludere la PROSSIMA sessione e considerare solo le FUTURE
        $sessioniFuture = array_slice($sessioniRimanenti, 1);
        
        // Chiamo la stessa funzione calcolaPuntiMassimiRimanenti() su questo nuovo array
        // In questo modo sommo i punti solo delle sessioni future, non della prossima
        return $this->calcolaPuntiMassimiRimanenti($sessioniFuture);
    }

    // ── Stato matematico del pilota ────────────────────────────────────────

    /**
     * Determina se un pilota può ancora raggiungere o superare il leader.
     * 
     * @return bool true se il pilota ha ancora possibilità matematiche
     */
    public function puoAncoraVincere(float $puntiX, float $puntiLeader, array $sessioniRimanenti): bool {
        // Calcolo il massimo di punti che il pilota X può ancora guadagnare
        // sommando il max di tutte le sessioni rimanenti
        $maxRecuperabili = $this->calcolaPuntiMassimiRimanenti($sessioniRimanenti);
        
        // Confronto: se (punti attuali di X + max recuperabili) è >= ai punti del leader,
        // allora X può TEORICAMENTE ancora vincere il campionato
        // Es: X ha 60, leader ha 80, max ricup = 30 → 60+30=90 >= 80? SÌ, può ancora vincere
        return ($puntiX + $maxRecuperabili) >= $puntiLeader;
    }

    /**
     * Genera lo stato matematico del pilota nel campionato.
     * 
     * @return string "Matematicamente Eliminato" | "Pareggio" | "In corsa per il titolo"
     */
    public function generaScenariCampionato(float $puntiX, float $puntiLeader, array $sessioniRimanenti): string {
        // CASE 1: Verifico se X può ancora vincere
        // Se la risposta è NO, allora X è fuori corsa matematicamente
        if (!$this->puoAncoraVincere($puntiX, $puntiLeader, $sessioniRimanenti)) {
            // X non può recuperare il divario, anche se vince tutte le gare rimanenti
            return "Matematicamente Eliminato";
        }
        
        // CASE 2: Se NON ci sono più sessioni (campionato finito) E X ha gli stessi punti del leader
        // empty($sessioniRimanenti) verifica se l'array è vuoto (nessuna gara rimasta)
        // $puntiX == $puntiLeader verifica se sono pari
        if (empty($sessioniRimanenti) && $puntiX == $puntiLeader) {
            // Il campionato è finito e siamo in perfetto pareggio
            return "Pareggio";
        }
        
        // CASE 3: Tutti gli altri casi = X è ancora in lotta per il titolo
        // (può vincere, ci sono sessioni rimaste, o è ancora teoricamente possibile)
        return "In corsa per il titolo";
    }

    // ── Tie-breaker ────────────────────────────────────────────────────────

    /**
     * Determina se il pilota X batte l'avversario in caso di parità punti,
     * basandosi sul conteggio delle posizioni ottenute (più P1, poi P2, ecc.).
     * 
     * @param int $numeroGaraX Numero macchina del pilota in analisi
     * @param int $numeroGaraAvv Numero macchina dell'avversario
     * @param array $vittoriePerPilota Struttura [numero_gara][posizione] => conteggio
     * @param string $tieBreaker Criterio: "posizioni" o "nessuno"
     * @return bool true se X vince il tie-breaker
     */
    public function xBatteAvvInParita(
        int    $numeroGaraX,
        int    $numeroGaraAvv,
        array  $vittoriePerPilota,
        string $tieBreaker
    ): bool {
        // STEP 1: Verifico il criterio di tie-breaker
        // Se il criterio NON è "posizioni", non applico il tie-breaker (ritorno false)
        if ($tieBreaker !== "posizioni") return false;

        // STEP 2: Estraggo le posizioni del pilota X e dell'avversario
        // La struttura è: $vittoriePerPilota[numero_gara][posizione] = conteggio
        // Es: [1][1] = 2 significa: pilota con numero gara 1 ha fatto P1 due volte
        $posizioniX   = $vittoriePerPilota[$numeroGaraX]   ?? [];  // Default array vuoto
        $posizioniAvv = $vittoriePerPilota[$numeroGaraAvv] ?? [];  // Default array vuoto

        // STEP 3: Raccolgo TUTTE le posizioni che compaiono nei dati di X o AVV
        // array_keys() estrae gli indici (le posizioni: 1, 2, 3, ...)
        // array_merge() unisce i due array di posizioni
        // array_unique() rimuove i duplicati (se entrambi hanno fatto P1 e P2)
        $tutteLePositions = array_unique(
            array_merge(array_keys($posizioniX), array_keys($posizioniAvv))
        );
        // sort() ordina l'array per posizione crescente (P1, P2, P3, ...)
        sort($tutteLePositions);

        // STEP 4: Ciclo through ogni posizione ordinata (P1 > P2 > P3 > ...)
        foreach ($tutteLePositions as $pos) {
            // Conto quante volte X ha ottenuto questa posizione (default 0 se non ce l'ha)
            $cX   = $posizioniX[$pos]   ?? 0;
            // Conto quante volte AVV ha ottenuto questa posizione
            $cAvv = $posizioniAvv[$pos] ?? 0;
            
            // Se X ha questa posizione PIU' volte di AVV, X VINCE il tie-breaker
            // Es: X ha 3 P1, AVV ne ha 2 → return true (X vince)
            if ($cX > $cAvv) return true;
            
            // Se AVV ha questa posizione PIU' volte di X, AVV VINCE e X PERDE
            if ($cX < $cAvv) return false;
            
            // Se sono uguali, continuo al ciclo successivo per confrontare la posizione dopo (P2, P3, ...)
        }
        
        // Se arriviamo qui, tutte le posizioni sono uguali (perfetto pareggio totale)
        // In questo caso X non batte AVV nel tie-breaker
        return false;
    }

    // ── Fasce di punteggio ────────────────────────────────────────────────

    /**
     * Collassa la points map in fasce di punteggio uniche.
     * Posizioni con gli stessi punti diventano una sola fascia.
     * Aggiunge sempre una fascia "0 pt" se non presente.
     * 
     * Output: array di fasce ordinate per punti DESC
     * Ogni fascia: [ 'pos' => posizione_rappresentativa, 'punti' => punti ]
     */
    private function costruisciFasce(array $pointsMap): array {
        // STEP 1: Inizializzo array vuoti
        // $fasce = conterrà le fasce di punteggio uniche
        // $puntiVisti = traccia i punti già aggiunti (per evitare duplicati)
        $fasce = [];
        $puntiVisti = [];

        // STEP 2: Scorro la mappa di punti (posizione => punti)
        // Es: P1 => 10, P2 => 10, P3 => 8, P4 => 6
        foreach ($pointsMap as $pos => $pts) {
            // Verifico se questo valore di punti l'ho già visto
            // in_array($pts, $puntiVisti, true) cerca $pts nell'array (true = controllo rigoroso tipo)
            if (!in_array($pts, $puntiVisti, true)) {
                // Se NON l'ho visto, lo aggiungo alle fasce
                // Creo un array con 'pos' (posizione rappresentativa) e 'punti' (valore punti)
                $fasce[] = ['pos' => $pos, 'punti' => $pts];
                // Segno che ho visto questo valore di punti
                $puntiVisti[] = $pts;
            }
        }

        // STEP 3: Aggiungo sempre una fascia "0 punti" se non già presente
        // Questo rappresenta le posizioni che non danno punti (DNF, uscite, ecc)
        if (!in_array(0.0, $puntiVisti, true)) {
            // Trovo la massima posizione nell'array (ultima posizione pagata)
            $ultimaPos = max(array_keys($pointsMap));
            // Aggiungo una fascia fittizia con posizione +1 e 0 punti
            $fasce[] = ['pos' => $ultimaPos + 1, 'punti' => 0.0];
        }

        // STEP 4: Ritorno l'array delle fasce (ordinato per punti decrescenti)
        // Es output: [['pos' => 1, 'punti' => 10], ['pos' => 3, 'punti' => 8], ['pos' => 4, 'punti' => 6], ['pos' => 5, 'punti' => 0]]
        return $fasce;
    }

    // ── Scenari prossima sessione ─────────────────────────────────────────

    /**
     * Algoritmo principale per il calcolo degli scenari di clinching
     * sulla prossima sessione.
     * 
     * Per ogni fascia di punteggio che il pilota X può ottenere:
     *   1. Calcola la fascia massima che ogni avversario può occupare
     *      rispettando il vincolo: puntiAvvDopo + puntiMaxFuture < puntiXDopo
     *   2. Ordina gli avversari dal più vincolato al meno vincolato
     *   3. Assegna le fasce rispettando mutua esclusività (una posizione = un pilota)
     *   4. Se lo scenario è valido, registra le condizioni per ogni avversario
     * 
     * @return array Scenari validi con posizioni e condizioni avversari
     */
    public function calcolaScenariProssimaSessione(
        float  $puntiX,
        int    $numeroGaraX,
        array  $classifica,
        array  $sessioniRimanenti,
        array  $pointsMapProssima,
        array  $vittoriePerPilota,
        string $tieBreaker
    ): array {

        // STEP 0: Validazione input
        // Se non abbiamo la points map della prossima sessione, non posso calcolare scenari
        if (empty($pointsMapProssima)) return [];

        // STEP 1: Calcolo i punti massimi delle sessioni DOPO la prossima
        // (esclude la prossima sessione dal calcolo)
        $puntiMaxFuture = $this->calcolaPuntiMassimiSessioniFuture($sessioniRimanenti);
        
        // STEP 2: Estraggo i punti attuali del leader (primo in classifica)
        $puntiLeader    = (float)$classifica[0]['totale_punti'];

        // STEP 3: Filtro la classifica per ottenere solo i contendenti rilevanti
        // "Contendenti" = piloti ancora in corsa, ESCLUDENDO X (il pilota in analisi)
        $contendenti = array_values(array_filter(
            $classifica,
            function($r) use ($numeroGaraX, $sessioniRimanenti, $puntiLeader) {
                // Scarto il pilota X (numero_gara === $numeroGaraX)
                if ((int)$r['numero_gara'] === $numeroGaraX) return false;
                
                // Scarto i piloti "Matematicamente Eliminati"
                // Solo i piloti "In corsa" o in "Pareggio" rimangono
                return $this->generaScenariCampionato(
                    (float)$r['totale_punti'], $puntiLeader, $sessioniRimanenti
                ) !== "Matematicamente Eliminato";
            }
        ));

        // STEP 4: Costruisco le fasce di punteggio per la prossima sessione
        // Questo raggruppa le posizioni che danno gli stessi punti
        $fasce = $this->costruisciFasce($pointsMapProssima);

        // STEP 5: Inizializzo l'array dei scenari validi che troverò
        $scenariSessione = [];

        // STEP 6: Per OGNI possibile fascia che X potrebbe ottenere nella prossima sessione
        // Analizzo se esiste uno scenario valido con gli altri contendenti
        foreach ($fasce as $fasciaX) {
            // FILTER: Considero solo fasce con punti positivi per X
            // (scenari dove X fa bene, non DNF o non punti)
            if ($fasciaX['punti'] <= 0.0) continue;

            // Estraggo la posizione rappresentativa della fascia e calcolo i punti totali di X
            $posX       = $fasciaX['pos'];  // Es: P1, P2, P3, ...
            $puntiXDopo = $puntiX + $fasciaX['punti'];  // Es: 60 + 10 = 70 punti totali per X

            // STEP 7A: Per questa fascia di X, calcolo il vincolo massimo per ogni avversario
            // Vincolo = quanto può guadagnare un avversario senza superare X
            $avversariConSoglia = [];  // Conterrà i dettagli di ogni avversario
            $scenarioPossibile  = true;  // Flag: questo scenario è ancora valido

            // STEP 7B: Scorro ogni avversario ancora in corsa
            foreach ($contendenti as $avv) {
                // Estraggo i dati dell'avversario
                $puntiAvv      = (float)$avv['totale_punti'];  // Punti attuali dell'avversario
                $numeroGaraAvv = (int)$avv['numero_gara'];     // Numero gara dell'avversario

                // Verifico il tie-breaker: X batte AVV in caso di parità punti?
                $xBatteInParita = $this->xBatteAvvInParita(
                    $numeroGaraX, $numeroGaraAvv,
                    $vittoriePerPilota, $tieBreaker
                );

                // CALCOLO DELLA SOGLIA = il limite massimo che AVV può raggiungere
                // Formula: puntiXDopo (quello che X raggiunge) - puntiAvv (attuali) - puntiMaxFuture (future)
                // Es: 70 - 55 - 20 = -5 (AVV non può superare X, anche con -5 di margin)
                $soglia = $puntiXDopo - $puntiAvv - $puntiMaxFuture;

                // STEP 7C: Trovo la fascia MASSIMA che AVV può occupare
                // Scorro le fasce da quella con più punti a quella con meno punti
                // e trovo la prima che rispetta la soglia
                $fasciaMaxAvv = null;  // Inizialmente non assegnata
                foreach ($fasce as $f) {
                    // Salto la fascia occupata da X (non disponibile per gli altri)
                    if ($f['pos'] === $posX) continue;
                    
                    // CRITERIO DI SOGLIA
                    // Se X batte AVV in tie-breaker: AVV può avere <= soglia (uguali punti va bene)
                    // Se X NON batte: AVV deve avere < soglia (deve stare rigorosamente sotto)
                    $rispettaSoglia = $xBatteInParita
                        ? ($f['punti'] <= $soglia)  // Uguaglianza ammessa
                        : ($f['punti'] < $soglia);   // Strettamente minore
                    
                    // Se questa fascia rispetta la soglia, è la massima per AVV
                    if ($rispettaSoglia) {
                        $fasciaMaxAvv = $f;  // Assegna questa fascia
                        break;  // Esco dal loop (ho trovato il massimo)
                    }
                }

                // Se NON trovo una fascia disponibile per AVV, questo scenario NON è valido
                if ($fasciaMaxAvv === null) {
                    // AVV non può stare in nessuna fascia → scenario impossibile
                    $scenarioPossibile = false;
                    break;  // Esco dal loop degli avversari (scenario fallito)
                }

                // STEP 7D: Registro questo avversario con i suoi vincoli
                $avversariConSoglia[] = [
                    'numero_gara'  => $numeroGaraAvv,      // ID della macchina
                    'pilota'       => $avv['pilota'],       // Nome pilota
                    'fasciaMax'    => $fasciaMaxAvv,        // Fascia massima raggiungibile
                    'puntiAttuali' => $puntiAvv,            // Punti attuali
                ];
            }

            // Se non è possibile assegnare una fascia a almeno un avversario, skip questo scenario
            if (!$scenarioPossibile) continue;

            // STEP 8: ORDINAMENTO degli avversari
            // Ordino dal più vincolato al meno vincolato
            // Questo facilita l'assegnazione di fasce successive (greedy algorithm)
            usort($avversariConSoglia, function($a, $b) {
                // CRITERIO 1: Confronto per fascia massima (punti crescenti)
                // L'avversario con meno punti disponibili viene prima
                $cmp = $a['fasciaMax']['punti'] <=> $b['fasciaMax']['punti'];
                if ($cmp !== 0) return $cmp;  // Se sono diversi, ordina per quello
                
                // CRITERIO 2: Se le fasce massime sono uguali, ordina per punti attuali (crescenti)
                // Questo dà priorità agli avversari più indietro (tie-breaker)
                return $a['puntiAttuali'] <=> $b['puntiAttuali'];
            });

            // STEP 9: ASSEGNAZIONE FASCE con mutua esclusività
            // Creo una lista di fasce disponibili (escludendo quella occupata da X)
            $fasceDisponibili = array_values(array_filter(
                $fasce,
                fn($f) => $f['pos'] !== $posX  // Mantieni solo le fasce NON occupate da X
            ));

            // Traccia delle assegnazioni: quale fascia è stata assegnata a quale avversario
            $assegnazioni  = [];   // [idx_avversario] => fascia_assegnata
            // Traccia quale fascia è già stata usata (per mutua esclusività)
            $fasceOccupate = [];   // Array di posizioni già assegnate

            // STEP 10: Ciclo per assegnare a ogni avversario una fascia disponibile
            foreach ($avversariConSoglia as $idx => $avv) {
                // Fascia da assegnare a questo avversario (inizialmente null)
                $assegnata = null;

                // CASE A: Se l'avversario ha fasciaMax <= 0 (può solo fare DNF/0 punti)
                if ($avv['fasciaMax']['punti'] <= 0.0) {
                    // Cerco la prima fascia con 0 punti disponibile
                    foreach ($fasceDisponibili as $f) {
                        if ($f['punti'] <= 0.0) { 
                            $assegnata = $f;  // Trovo la fascia 0 punti
                            break; 
                        }
                    }
                    // Se non trovo nemmeno una fascia 0, scenario fallisce
                    if ($assegnata === null) { 
                        $scenarioPossibile = false; 
                        break; 
                    }
                    // Assegno e continuo al prossimo avversario
                    $assegnazioni[$idx] = $assegnata;
                    continue;
                }

                // CASE B: L'avversario ha fasciaMax > 0 (può fare punti)
                // Cerco la migliore fascia disponibile che rispetta il vincolo
                foreach ($fasceDisponibili as $f) {
                    // PREFERENZA 1: Se trovo fascia 0 punti, la assegno (non occupa fascia positiva)
                    if ($f['punti'] <= 0.0) {
                        $assegnata = $f;  // Prendi la 0 punti e basta
                        break;
                    }
                    
                    // PREFERENZA 2: Salto se la fascia è già stata occupata
                    if (in_array($f['pos'], $fasceOccupate)) continue;
                    
                    // PREFERENZA 3: Se la fascia rispetta il limite, assegnala
                    if ($f['punti'] <= $avv['fasciaMax']['punti']) {
                        $assegnata = $f;  // Questa fascia è compatibile
                        break;  // Esco dal loop (ho trovato una fascia valida)
                    }
                }

                // Se non trovo alcuna fascia disponibile, scenario fallisce
                if ($assegnata === null) {
                    $scenarioPossibile = false;
                    break;
                }

                // Registro l'assegnazione
                $assegnazioni[$idx] = $assegnata;
                // Se la fascia è positiva, marcala come occupata (altri non possono prenderla)
                if ($assegnata['punti'] > 0.0) {
                    $fasceOccupate[] = $assegnata['pos'];
                }
            }

            // Se non siamo riusciti ad assegnare fasce a tutti, skip
            if (!$scenarioPossibile) continue;

            // STEP 11: COSTRUZIONE CONDIZIONI FINALI
            // Preparo i dati da ritornare al frontend
            // Estraggo la fascia massima disponibile tra quelle rimaste
            $puntiFasciaMaxDisponibile = $fasceDisponibili[0]['punti'] ?? 0.0;

            // Ciclo per registrare solo le condizioni RILEVANTI per la visualizzazione
            $condizioniFinali = [];
            foreach ($avversariConSoglia as $idx => $avv) {
                // Estraggo la fascia che è stata assegnata a questo avversario
                $fasciaAssegnata = $assegnazioni[$idx];
                
                // FILTER: Skip se la fascia assegnata è "troppo alta" rispetto al massimo disponibile
                // (significa che l'avversario NON è realmente vincolato)
                if ($fasciaAssegnata['punti'] >= $puntiFasciaMaxDisponibile) continue;
                
                // Aggiungo una condizione di vincolo: "Se X fa P1, AVV può fare massimo P3 (6 punti)"
                $condizioniFinali[] = [
                    'numero_gara' => $avv['numero_gara'],      // ID macchina
                    'pilota'      => $avv['pilota'],            // Nome pilota
                    'pos_max'     => $fasciaAssegnata['pos'],   // Posizione massima raggiungibile
                    'punti_max'   => $fasciaAssegnata['punti'],  // Punti massimi raggiungibili
                ];
            }

            // STEP 12: Aggiungo questo scenario alla lista dei risultati
            $scenariSessione[] = [
                'pos_x'          => $posX,               // Posizione che X ottiene
                'punti_x'        => $fasciaX['punti'],   // Punti che X ottiene
                'condizioni_avv' => $condizioniFinali,   // Vincoli per gli avversari
            ];
        }

        // STEP 13: Ritorno tutti gli scenari validi trovati
        // Il frontend li userà per mostrare le possibilità di clinching
        return $scenariSessione;
    }
}