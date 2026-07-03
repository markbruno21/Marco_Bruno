<?php
/**
 * NumeroMacchina.php
 * 
 * ENTITY — Rappresenta una macchina da gara.
 * 
 * RUOLO: Modello del dominio per le macchine partecipanti. Ogni macchina
 * ha un numero di gara, un modello, e appartiene a un team, un campionato
 * e una classe. Questa entità è centrale perché collega piloti, risultati
 * e penalità al contesto di gara.
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 * Tutte le FK sono modificabili per gestire trasferimenti durante la stagione.
 */

class NumeroMacchina
{
    private int $id_numero_macchina;
    private int $numero_gara;
    private string $modello;
    private int $fk_id_team;
    private int $fk_id_campionato;
    private int $fk_id_classe;

    public function __construct(int $id_numero_macchina, int $numero_gara, string $modello, int $fk_id_team, int $fk_id_campionato, int $fk_id_classe) {
        $this->id_numero_macchina = $id_numero_macchina;
        $this->setNumeroGara($numero_gara);
        $this->setModello($modello);
        $this->setFkIdTeam($fk_id_team);
        $this->setFkIdCampionato($fk_id_campionato);
        $this->setFkIdClasse($fk_id_classe);
    }

    public function getIdNumeroMacchina(): int {
        return $this->id_numero_macchina;
    }

    public function getNumeroGara(): int {
        return $this->numero_gara;
    }

    public function getModello(): string {
        return $this->modello;
    }

    public function getFkIdTeam(): int {
        return $this->fk_id_team;
    }

    public function getFkIdCampionato(): int {
        return $this->fk_id_campionato;
    }

    public function getFkIdClasse(): int {
        return $this->fk_id_classe;
    }

    // I setter permettono modifiche durante la stagione (trasferimenti, cambio classe)
    public function setNumeroGara(int $numero_gara): void {
        $this->numero_gara = $numero_gara;
    }

    public function setModello(string $modello): void {
        $this->modello = $modello;
    }

    public function setFkIdTeam(int $fk_id_team): void {
        $this->fk_id_team = $fk_id_team;
    }

    public function setFkIdCampionato(int $fk_id_campionato): void {
        $this->fk_id_campionato = $fk_id_campionato;
    }

    public function setFkIdClasse(int $fk_id_classe): void {
        $this->fk_id_classe = $fk_id_classe;
    }
}