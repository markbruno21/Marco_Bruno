<?php
/**
 * PointsMap.php
 * 
 * ENTITY — Mappa posizione-punti per un formato di punteggio.
 * 
 * RUOLO: Modello del dominio per l'assegnazione punti. Ogni formato
 * ha una mappa che associa una posizione di arrivo ai punti guadagnati.
 * Es. posizione 1 = 25 punti, posizione 2 = 18 punti, ecc.
 * 
 * STATO: Entity anemic — mappata direttamente dal Repository.
 */

class PointsMap
{
    private int $id_points_map;
    private int $fk_id_format;
    private int $posizione;
    private float $punti;

    public function __construct(int $id_points_map, int $fk_id_format, int $posizione, float $punti) {
        $this->id_points_map = $id_points_map;
        $this->setFkIdFormat($fk_id_format);
        $this->setPosizione($posizione);
        $this->setPunti($punti);
    }

    public function getIdPointsMap(): int {
        return $this->id_points_map;
    }

    public function getFkIdFormat(): int {
        return $this->fk_id_format;
    }

    public function getPosizione(): int {
        return $this->posizione;
    }

    public function getPunti(): float {
        return $this->punti;
    }

    public function setFkIdFormat(int $fk_id_format): void {
        $this->fk_id_format = $fk_id_format;
    }

    public function setPosizione(int $posizione): void { 
        $this->posizione = $posizione;
    }

    /**
     * @throws Exception Se i punti sono negativi
     */
    public function setPunti(float $punti): void {
        if ($punti < 0) {
            throw new Exception("I punti non possono essere negativi.");
        }
        $this->punti = $punti;
    }
}