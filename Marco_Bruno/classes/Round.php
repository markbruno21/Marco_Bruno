<?php
/**
 * Round.php
 * 
 * ENTITY — Rappresenta un round (tappa) di un campionato.
 * 
 * RUOLO: Modello del dominio per le tappe del calendario gare.
 * Ogni round appartiene a un campionato, ha un nome circuito e un ordine
 * che determina la sequenza nel campionato.
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 */

class Round
{
    private int $id_round;
    private int $fk_id_campionato;
    private string $nome_circuito;
    private int $ordine;

    public function __construct(int $id_round, int $fk_id_campionato, string $nome_circuito, int $ordine) {
        $this->id_round = $id_round;
        $this->fk_id_campionato = $fk_id_campionato;
        $this->setNomeCircuito($nome_circuito);
        $this->setOrdine($ordine);
    }

    public function getIdRound(): int {
        return $this->id_round;
    }

    public function getFkIdCampionato(): int {
        return $this->fk_id_campionato;
    }

    public function getNomeCircuito(): string {
        return $this->nome_circuito;
    }

    public function getOrdine(): int {
        return $this->ordine;
    }

    public function setNomeCircuito(string $nome_circuito): void { 
        $this->nome_circuito = $nome_circuito;
    }

    public function setOrdine(int $ordine): void {
        $this->ordine = $ordine;
    }
}