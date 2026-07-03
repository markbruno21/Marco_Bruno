<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Risultato.php';

// Repository per gestire i risultati delle gare.
// Contiene override speciali per mostrare dati completi al frontend.
class RisultatoRepository extends BaseRepository {
    public function getTable(): string { return "risultato"; }
    public function getPrimaryKey(): string { return "id_risultato"; }

//OVERRIDE PER VEDERE I DATI GIUSTI ASSOCIATI AI RISULTATI IN FRONTEND
    // SOVRASCRIVIAMO il metodo del BaseRepository solo per i risultati!
    public function getRowsByForeignKey(string $nomeColonnaFk, int $idPadre): array {
        // Convalida il nome della colonna per evitare SQL Injection
        if (!in_array($nomeColonnaFk, $this->getColumnNames(), true)) {
            throw new InvalidArgumentException("Colonna chiave esterna non valida.");
        }
        
        // Fare una join per vedere i dati che ci servono
        $query = "
            SELECT 
                r.id_risultato, 
                nm.numero_gara AS numero_macchina, 
                p.nome_cognome AS pilota,
                r.posizione_arrivo, 
                r.punti_guadagnati, 
                r.status_gara
            FROM risultato r
            JOIN numero_macchina nm ON r.fk_id_numero_macchina = nm.id_numero_macchina
            LEFT JOIN pilota p ON p.fk_id_macchina = nm.id_numero_macchina
            WHERE r." . $nomeColonnaFk . " = :id
            ORDER BY r.posizione_arrivo ASC
        ";
//Dobbiamo fare in modo che l'istruzione guardi solo i risultati del round che ci interessano
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id' => $idPadre]);
        
        return $istruzione->fetchAll(PDO::FETCH_ASSOC);
    }

    // SECONDO OVERRIDE PER I RISULTATI DI CAMPIONATO
    // Questo metodo calcola la classifica complessiva di un campionato
    // sommando i punti guadagnati da ogni macchina in tutte le sessioni.
    public function getClassificaCampionato(int $id_campionato): array {
          $query = "SELECT 
        nm.numero_gara,
        p.nome_cognome AS pilota,
        t.nome_team AS team,
        SUM(r.punti_guadagnati) AS totale_punti
    FROM risultato r
    JOIN numero_macchina nm ON r.fk_id_numero_macchina = nm.id_numero_macchina
    LEFT JOIN pilota p ON p.fk_id_macchina = nm.id_numero_macchina 
    JOIN sessione s ON r.fk_id_sessione = s.id_sessione
    JOIN round ro ON s.fk_id_round = ro.id_round
    JOIN team t ON nm.fk_id_team = t.id_team
    WHERE ro.fk_id_campionato = :id
    GROUP BY nm.id_numero_macchina, nm.numero_gara, p.nome_cognome, t.nome_team
    ORDER BY totale_punti DESC
    ";

    $istruzione = $this->db->prepare($query);
    $istruzione->execute([':id' => $id_campionato]);
    return $istruzione->fetchAll(PDO::FETCH_ASSOC);

    }
}