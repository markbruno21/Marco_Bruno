<?php
/**
 * FormatPunteggio.php
 * 
 * ENTITY — Rappresenta il formato di assegnazione punti.
 * 
 * RUOLO: Modello del dominio per i sistemi di punteggio (es. "Sprint", 
 * "Endurance"). Ogni sessione di gara usa un formato che determina
 * quanti punti vengono assegnati per ogni posizione (definiti in
 * tabella points_map).
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 */

class FormatPunteggio
{
    private int $id_format;
    private string $format;

    public function __construct(int $id_format, string $format) {
        $this->id_format = $id_format;
        $this->setFormat($format);
    }

    public function getIdFormat(): int {
        return $this->id_format;
    }

    public function getFormat(): string {
        return $this->format;
    }

    /**
     * @throws Exception Se il nome formato è vuoto
     */
    public function setFormat(string $format): void { 
        if (empty(trim($format))) {
            throw new Exception("Il nome del formato non può essere vuoto.");
        }
        $this->format = $format;     
    }
}