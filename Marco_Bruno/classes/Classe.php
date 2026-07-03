<?php
/**
 * Classe.php
 * 
 * ENTITY — Rappresenta una categoria di gara (es. Classe A, Classe B).
 * 
 * RUOLO: Modello del dominio per la classificazione delle macchine.
 * Ogni macchina appartiene a una classe che determina la categoria
 * di competizione.
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 * Pronta per future regole (es. classi con punteggi diversi).
 */

class Classe
{
    private int $id_classe;
    private string $tipo_classe;

    public function __construct(int $id_classe, string $tipo_classe) {
        $this->id_classe = $id_classe;
        $this->setTipoClasse($tipo_classe);
    }

    public function getIdClasse(): int {
        return $this->id_classe;
    }

    public function getTipoClasse(): string {
        return $this->tipo_classe;
    }

    /**
     * @throws Exception Se il tipo è vuoto dopo il trim
     */
    public function setTipoClasse(string $tipo_classe): void {
        if (empty(trim($tipo_classe))) {
            throw new Exception("Il tipo di classe non può essere vuoto.");
        }
        $this->tipo_classe = $tipo_classe;
    }
}