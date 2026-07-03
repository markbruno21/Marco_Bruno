<?php
/**
 * =============================================================================
 * FILE: repositories/BaseRepository.php
 * RUOLO: Classe astratta base per tutti i Repository.
 * 
 * Implementa il Design Pattern Template Method: definisce lo scheletro
 * delle operazioni CRUD, lasciando alle sottoclassi solo l'identificazione
 * della tabella e della chiave primaria.
 * 
 * METODI:
 *   - deleteById(): cancellazione sicura con prepared statement
 *   - getRowById(): lettura singolo record
 *   - getAllRows(): lettura tutti i record
 *   - getRowsByForeignKey(): lettura figli di un genitore (navigazione)
 *   - getColumnNames(): nomi colonne per introspection
 *   - getSchema(): struttura tabella per generazione form dinamici
 * =============================================================================
 */

abstract class BaseRepository
{
    protected PDO $db;

    public function __construct(PDO $connessione)
    {
        $this->db = $connessione;
    }

    /** @return string Nome tabella (implementato dalle sottoclassi) */
    abstract public function getTable(): string;

    /** @return string Nome chiave primaria (implementato dalle sottoclassi) */
    abstract public function getPrimaryKey(): string;

    /** Cancella record per ID. Restituisce true se ha cancellato almeno una riga. */
    public function deleteById(int $id): bool
    {    
        $query = "DELETE FROM " . $this->getTable() . " WHERE " . $this->getPrimaryKey() . " = :id";
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id' => $id]);
        return $istruzione->rowCount() >= 1;
    }

    /** Recupera singolo record per ID. Restituisce null se non trovato. */
    public function getRowById(int $id): ?array
    {
        $query = "SELECT * FROM " . $this->getTable() . " WHERE " . $this->getPrimaryKey() . " = :id";
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id' => $id]);
        $riga = $istruzione->fetch(PDO::FETCH_ASSOC);
        return $riga ?: null;
    }

    /** Recupera tutti i record della tabella. */
    public function getAllRows(): array
    {
        $query = "SELECT * FROM " . $this->getTable();
        $istruzione = $this->db->prepare($query);
        $istruzione->execute();
        return $istruzione->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Recupera record filtrati per chiave esterna.
     * Usato per navigazione matrioska (es. tutti i round di un campionato).
     */
    public function getRowsByForeignKey(string $nomeColonnaFk, int $idPadre): array
    {
        $query = "SELECT * FROM " . $this->getTable() . " WHERE " . $nomeColonnaFk . " = :id";
        $istruzione = $this->db->prepare($query);
        $istruzione->execute([':id' => $idPadre]);
        return $istruzione->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Restituisce i nomi delle colonne (senza caricare dati). */
    public function getColumnNames(): array
    {
        $query = "SELECT * FROM " . $this->getTable() . " LIMIT 0";
        $istruzione = $this->db->query($query);
        $colonne = [];
        for ($i = 0; $i < $istruzione->columnCount(); $i++) {
            $col = $istruzione->getColumnMeta($i);
            $colonne[] = $col['name'];
        }
        return $colonne;
    }

    /** Restituisce lo schema completo della tabella (DESCRIBE). */
    //Quando il router riceve ?schema=true, chiama questo metodo per generare i form dinamici nel frontend.
    public function getSchema(): array
    {
        $query = "DESCRIBE " . $this->getTable();
        $istruzione = $this->db->prepare($query);
        $istruzione->execute();
        return $istruzione->fetchAll(PDO::FETCH_ASSOC); //faccio il mio array associativo con i campi della tabella
    }
}