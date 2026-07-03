<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/PointsMap.php';

class PointsMapRepository extends BaseRepository {
    public function getTable(): string { return "points_map"; }
    public function getPrimaryKey(): string { return "id_points_map"; }

    // Restituisce i punti per una posizione specifica in un formato specifico
    public function getPuntiByFormatAndPosizione(int $id_format, int $posizione): float {
        $query = "SELECT punti FROM points_map WHERE fk_id_format = :fmt AND posizione = :pos";
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':fmt' => $id_format, ':pos' => $posizione]);
        $punti = $istruzione->fetchColumn();
        return $punti !== false ? (float)$punti : 0.0;
    }
}