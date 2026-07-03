<?php
/**
 * Risultato.php
 * 
 * ENTITY — Rappresenta il risultato di una macchina in una sessione.
 * 
 * RUOLO: Modello del dominio per i risultati di gara. Gestisce la coerenza
 * tra stato della gara (DNF, DNS, DSQ) e posizione/punteggio.
 * 
 * STATO: ATTIVA — La validazione statica validate() è chiamata da router.php
 * prima di ogni INSERT/UPDATE. I setter implementano regole business cruciali:
 * - Pilota ritirato/squalificato non può avere posizione
 * - Posizione deve essere > 0
 * - Punti base non possono essere negativi
 */

class Risultato
{   
    private int $id_risultato;
    private int $fk_id_sessione;
    private int $fk_id_numero_macchina;
    private ?string $status_gara;
    private ?int $posizione_arrivo;
    private float $punti_guadagnati;

    public function __construct(int $id_risultato, int $fk_id_sessione, int $fk_id_numero_macchina, ?string $status_gara, ?int $posizione_arrivo, float $punti_guadagnati) {
        $this->id_risultato = $id_risultato;
        $this->fk_id_sessione = $fk_id_sessione;
        $this->fk_id_numero_macchina = $fk_id_numero_macchina;
        $this->setStatusGara($status_gara);
        $this->setPosizioneArrivo($posizione_arrivo);
        $this->setPuntiGuadagnati($punti_guadagnati);
    }

    public function getIdRisultato(): int {
        return $this->id_risultato;
    }

    public function getFkIdSessione(): int {
        return $this->fk_id_sessione;
    }

    public function getFkIdNumeroMacchina(): int {
        return $this->fk_id_numero_macchina;
    }

    public function getStatusGara(): ?string {
        return $this->status_gara;
    }

    public function getPosizioneArrivo(): ?int {
        return $this->posizione_arrivo;
    }

    public function getPuntiGuadagnati(): float {
        return $this->punti_guadagnati;
    }

    /**
     * Gestisce lo stato della gara. Se DNS o DSQ, azzera posizione e punti.
     */
    public function setStatusGara(?string $status_gara): void {
        if ($status_gara == 'DNS' || $status_gara === 'DSQ') {
            $this->posizione_arrivo = null;
            $this->punti_guadagnati = 0.0;
        }
        $this->status_gara = $status_gara;
    }

    /**
     * @throws Exception Se il pilota ha uno status e viene assegnata una posizione
     * @throws Exception Se la posizione è <= 0
     */
    public function setPosizioneArrivo(?int $posizione_arrivo): void {
        if ($this->status_gara !== null && $posizione_arrivo !== null) {
            throw new Exception("Errore: Impossibile assegnare una posizione a un pilota ritirato o squalificato.");
        }
        if ($posizione_arrivo !== null && $posizione_arrivo <= 0) {
            throw new Exception("Errore: La posizione di arrivo deve essere maggiore di zero.");
        }
        $this->posizione_arrivo = $posizione_arrivo;
    }

    /**
     * @throws Exception Se i punti sono negativi
     */
    public function setPuntiGuadagnati(float $punti_guadagnati): void {
        if ($punti_guadagnati < 0) {
            throw new Exception("Errore: I punti base guadagnati non possono essere negativi.");
        }
        $this->punti_guadagnati = $punti_guadagnati;
    }

    /**
     * Validazione statica per il router.
     * Chiamata da router.php prima di INSERT/UPDATE quando entity='risultato'.
     * 
     * @param array $data Dati JSON decodificati dal frontend
     * @throws Exception Se i dati violano le regole di coerenza
     */
    public static function validate($data): void {
        if (isset($data['punti_guadagnati']) && $data['punti_guadagnati'] < 0) {
            throw new Exception("Errore: I punti base guadagnati non possono essere negativi.");
        }
        if (isset($data['posizione_arrivo']) && $data['posizione_arrivo'] !== null && $data['posizione_arrivo'] <= 0) {
            throw new Exception("Errore: La posizione di arrivo deve essere maggiore di zero.");
        }
        if (isset($data['status_gara']) && isset($data['posizione_arrivo'])) {
            $status_gara = $data['status_gara'];
            $posizione_arrivo = $data['posizione_arrivo'];
            if ($status_gara !== null && $posizione_arrivo !== null) {
                throw new Exception("Errore: Impossibile assegnare una posizione a un pilota ritirato o squalificato.");
            }
        }
    }
}