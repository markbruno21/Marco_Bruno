<?php
/**
 * SessioneRepository.php
 * 
 * REPOSITORY CON PROIEZIONE A OGGETTI
 * 
 * Questo repository ha un comportamento speciale rispetto agli altri:
 * restituisce oggetti Sessione invece di array associativi.
 * 
 * MOTIVAZIONE ARCHITETTURALE:
 * Il consumatore di questo metodo è ChampionshipCalculator (Service di business logic),
 * non il frontend. Il Calculator ha bisogno di:
 *   - getFkIdFormat(): int  → per determinare i punti massimi del formato
 *   - getTipoSessione(): string → per la label "prossima sessione"
 *   - isCompletata(): bool → per filtrare solo sessioni da disputare
 * 
 * Questi metodi tipizzati offrono:
 *   1. Type safety: il Calculator non dipende dalla struttura del DB
 *   2. Incapsulamento: la logica di business è separata dall'accesso dati
 *   3. Testabilità: il Calculator può essere testato con mock di Sessione
 * 
 * Tutti gli altri Repository restituiscono array associativi (PDO::FETCH_ASSOC)
 * perché il frontend JS consuma JSON diretto, senza bisogno di comportamento.
 */

require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Sessione.php';

class SessioneRepository extends BaseRepository {
    public function getTable(): string { return "sessione"; }
    public function getPrimaryKey(): string { return "id_sessione"; }

    /**
     * Restituisce le sessioni NON completate di un campionato,
     * proiettate come OGGETTI Sessione per il dominio business.
     * 
     * @return Sessione[] Array di oggetti, non array associativi
     */
    public function getSessioniRimanentiByCampionato(int $id_campionato): array {
        $query = "
            SELECT s.* 
            FROM sessione s
            JOIN round r ON s.fk_id_round = r.id_round
            WHERE r.fk_id_campionato = :id_campionato AND s.completata = 0
        ";
        
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id_campionato' => $id_campionato]);
        
        $righe = $istruzione->fetchAll(PDO::FETCH_ASSOC);
        $sessioni_rimanenti = [];

        foreach ($righe as $riga) {
            $sessioni_rimanenti[] = new Sessione(
                $riga['id_sessione'], 
                $riga['fk_id_round'], 
                $riga['tipo_sessione'], 
                (int)$riga['fk_id_format'],
                $riga['fk_id_sessione_padre']
            );
        }
        
        return $sessioni_rimanenti;
    }
}