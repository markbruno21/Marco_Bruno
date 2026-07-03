<?php
/**
 * Pilota.php
 * 
 * ENTITY — Rappresenta un pilota nel sistema.
 * 
 * RUOLO: Modello del dominio per i piloti. Ogni pilota è collegato a una
 * macchina tramite fk_id_macchina. Un pilota può cambiare macchina durante
 * la stagione (setter disponibile).
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 */

class Pilota
{ 
    private int $id_pilota;
    private string $nome_cognome;
    private int $fk_id_macchina;

    public function __construct(int $id_pilota, string $nome_cognome, int $fk_id_macchina) {
        $this->id_pilota = $id_pilota;
        $this->setNomeCognome($nome_cognome);
        $this->setFkIdMacchina($fk_id_macchina);
    }

    public function getNomeCognome(): string {
        return $this->nome_cognome;
    }

    public function setNomeCognome(string $nuovoNome): void {
        $this->nome_cognome = $nuovoNome;
    }

    public function getIdPilota(): int {
        return $this->id_pilota;
    }

    public function getFkIdMacchina(): int {
        return $this->fk_id_macchina;
    }

    /**
     * Permette il trasferimento del pilota su altra macchina.
     */
    public function setFkIdMacchina(int $nuova_macchina): void { 
        $this->fk_id_macchina = $nuova_macchina;
    }
}