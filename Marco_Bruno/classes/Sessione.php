<?php
/**
 * Sessione.php
 * 
 * ENTITY — Rappresenta una sessione di gara (Qualifica, Gara, Sprint, ecc.).
 * 
 * RUOLO: Modello del dominio per le sessioni. Ogni sessione appartiene a un
 * round, usa un formato di punteggio, può avere una sessione padre (es. Gara
 * che dipende dalla Qualifica), e ha uno stato di completamento.
 * 
 * STATO: ATTIVA — Questa classe è istanziata da SessioneRepository e usata
 * direttamente dal ChampionshipCalculator per determinare i punti massimi
 * rimanenti e la tipologia della prossima sessione.
 */

class Sessione
{
    private int $id_sessione;
    private int $fk_id_round;
    private string $tipo_sessione;
    private int $fk_id_format;
    private ?int $fk_id_sessione_padre;
    private bool $completata;

    public function __construct(int $id_sessione, int $fk_id_round, string $tipo_sessione, int $fk_id_format, ?int $fk_id_sessione_padre, bool $completata = false) {
        $this->id_sessione = $id_sessione;
        $this->setFkIdRound($fk_id_round);
        $this->setTipoSessione($tipo_sessione);
        $this->setFkIdFormat($fk_id_format);
        $this->setFkIdSessionePadre($fk_id_sessione_padre);
        $this->setCompletata($completata);
    }

    public function getIdSessione(): int {
        return $this->id_sessione;
    }

    public function getFkIdRound(): int {
        return $this->fk_id_round;
    }

    /**
     * Restituisce il tipo di sessione (es. "Qualifica", "Gara").
     * Usato dal ChampionshipCalculator per la label della prossima sessione.
     */
    public function getTipoSessione(): string {
        return $this->tipo_sessione;
    }

    /**
     * Restituisce l'ID del formato punteggio.
     * Usato dal ChampionshipCalculator per calcolare i punti massimi.
     */
    public function getFkIdFormat(): int {
        return $this->fk_id_format;
    }

    public function getFkIdSessionePadre(): ?int { 
        return $this->fk_id_sessione_padre;
    }

    public function setFkIdRound(int $fk_id_round): void {
        $this->fk_id_round = $fk_id_round;
    }

    public function setTipoSessione(string $tipo_sessione): void {
        $this->tipo_sessione = $tipo_sessione;
    }

    public function setFkIdFormat(int $fk_id_format): void {
        $this->fk_id_format = $fk_id_format;
    }

    public function setFkIdSessionePadre(?int $fk_id_sessione_padre): void {
        $this->fk_id_sessione_padre = $fk_id_sessione_padre;
    }

    /**
     * Indica se la sessione è già stata disputata.
     */
    public function isCompletata(): bool {
        return $this->completata;
    }

    public function setCompletata(bool $completata): void {
        $this->completata = $completata;
    }
}