<?php
/**
 * Team.php
 * 
 * ENTITY — Rappresenta una scuderia (team).
 * 
 * RUOLO: Modello del dominio per le scuderie. Ogni team può avere più
 * numeri macchina associati (relazione uno-a-molti).
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 * L'array $numeri_macchina è preparato per future estensioni ma non
 * popolato attivamente nel flusso corrente.
 */

class Team {
    private int $id_team;
    private string $nome_team;
    private array $numeri_macchina = []; 

    public function __construct(int $id, string $nome) {
        $this->id_team = $id;
        $this->setNomeTeam($nome);
    }

    public function getIdTeam(): int {
        return $this->id_team;
    }

    public function getNomeTeam(): string {
        return $this->nome_team;
    }

    public function setNomeTeam(string $nome_team): void {
        $this->nome_team = $nome_team;
    }

    /**
     * Restituisce gli ID delle macchine associate.
     * Preparato per future implementazioni della relazione completa.
     */
    public function getNumeriMacchina(): array {
        return $this->numeri_macchina;
    }

    /**
     * Aggiunge una macchina alla relazione uno-a-molti.
     */
    public function addNumeroMacchina(int $id_nuova_macchina): void {
        $this->numeri_macchina[] = $id_nuova_macchina;
    } 
}