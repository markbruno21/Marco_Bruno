<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Penalita.php';

// Repository per leggere e gestire le penalità delle macchine.
class PenalitaRepository extends BaseRepository {
    public function getTable(): string { return "penalita"; }
    public function getPrimaryKey(): string { return "id_penalita"; }

  public function getRowsByForeignKey(string $nomeColonnaFk, int $idPadre): array {
        // Convalida il nome della colonna per evitare SQL Injection
        if (!in_array($nomeColonnaFk, $this->getColumnNames(), true)) {
            throw new InvalidArgumentException("Colonna chiave esterna non valida.");
        }

        $query = "
            SELECT 
                p.id_penalita, 
                p.descrizione, 
                p.scalo_punti, 
                m.numero_gara AS numero_macchina,
                pi.nome_cognome AS pilota
            FROM penalita p
            JOIN numero_macchina m ON p.fk_id_macchina = m.id_numero_macchina
            LEFT JOIN pilota pi ON pi.fk_id_macchina = m.id_numero_macchina
            WHERE p." . $nomeColonnaFk . " = :id
            ORDER BY p.id_penalita ASC
        ";
        // Questa query restituisce le penalità con alcune informazioni aggiuntive,
        // come il numero macchina e il nome del pilota associato.
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id' => $idPadre]);
        
        return $istruzione->fetchAll(PDO::FETCH_ASSOC);
    }
}