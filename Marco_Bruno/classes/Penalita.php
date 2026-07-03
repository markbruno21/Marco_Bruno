<?php
/**
 * Penalita.php
 * 
 * ENTITY — Rappresenta una penalità applicata a una macchina.
 * 
 * RUOLO: Modello del dominio per le sanzioni. Le penalità sottraggono punti
 * al pilota e sono associate a una sessione specifica.
 * 
 * STATO: ATTIVA — La validazione statica validate() è chiamata da router.php
 * prima di ogni INSERT/UPDATE. I setter con logica di controllo sono pronti
 * per essere usati se l'Entity viene istanziata nel flusso dati.
 */

class Penalita
{
    private int $id_penalita;
    private string $descrizione;
    private int $scalo_punti;
    private int $fk_id_sessione;
    private int $fk_id_macchina;

    public function __construct(int $id_penalita, string $descrizione, int $fk_id_sessione, int $fk_id_macchina, int $scalo_punti) {
        $this->id_penalita = $id_penalita;
        $this->descrizione = $descrizione;
        $this->fk_id_sessione = $fk_id_sessione;
        $this->setFkIdMacchina($fk_id_macchina);
        $this->setScaloPunti($scalo_punti);
    }

    public function getIdSessione(): int {
        return $this->fk_id_sessione;
    }

    public function getIdPenalita(): int {
        return $this->id_penalita;
    }

    public function getDescrizione(): string {
        return $this->descrizione;
    }

    public function getScaloPunti(): int {
        return $this->scalo_punti;
    }

    public function getFkIdMacchina(): int {
        return $this->fk_id_macchina;
    }

    /**
     * @throws Exception Se i punti di penalità sono negativi
     * @throws Exception Se superano il tetto massimo di 100
     */
    public function setScaloPunti(int $punti): void {
        if ($punti < 0) {
            throw new Exception("Errore: i punti di penalità non possono essere negativi.");
        }
        if ($punti > 100) {
            $this->scalo_punti = 100;
        } else {
            $this->scalo_punti = $punti;
        }
    }

    public function setFkIdMacchina(int $fk_id_macchina): void {
        $this->fk_id_macchina = $fk_id_macchina;
    }

    /**
     * Validazione statica per il router.
     * Chiamata da router.php prima di INSERT/UPDATE quando entity='penalita'.
     * 
     * @param array $data Dati JSON decodificati dal frontend
     * @throws Exception Se scalo_punti è negativo
     */
    public static function validate($data): void {
        if (isset($data['scalo_punti'])) {
            $scalo_punti = $data['scalo_punti'];
            if ($scalo_punti < 0) {
                throw new Exception("Errore: i punti di penalità non possono essere negativi.");
            }
        }
    }
}