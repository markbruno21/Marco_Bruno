<?php
/**
 * =============================================================================
 * FILE: config/Database.php
 * RUOLO: Connessione PDO al database MySQL.
 * 
 * Incapsula le credenziali XAMPP e restituisce un oggetto PDO configurato
 * con gestione errori tramite eccezioni.
 * =============================================================================
 */

class Database {
    private string $host = "127.0.0.1"; // Indirizzo del server MySQL (localhost)
    private string $db_name = "calcolatore_punti"; // Nome del database da utilizzare
    private string $username = "root"; // Nome utente per la connessione al database
    private string $password = ""; // Password per la connessione al database (vuota per XAMPP)
    private ?PDO $conn = null; // Oggetto PDO per la connessione al database, inizialmente null

    /**
     * Tenta connessione al database.
     * @return PDO|null Oggetto connessione o null in caso di errore
     */

    //Qui creo GetConnection() che restituisce un oggetto PDO configurato per connettersi al database MySQL.
    public function getConnection(): ?PDO {
        // Inizializzo la connessione a null all'inizio del metodo per garantire che non ci siano connessioni residue
        $this->conn = null;
        // Questo è fondamentale perché, se i parametri fossero errati PHP genererebbe un errore fatale che bloccherebbe l'intero sito
        try {
            //mysql il driver da usare:host= specifica l'host del database, dbname= specifica il nome del database e charset=utf8mb4 garantisce la compatibilità con tutti i caratteri Unicode
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=utf8mb4";
            // Si esegue il tentativo di login al database MySQL usando il DSN e le credenziali definite in precedenza
            $this->conn = new PDO($dsn, $this->username, $this->password); 
            //Questa riga è vitale: istruisce PDO a lanciare eccezioni ogni volta che si verifica un errore SQL (es. una tabella che non esiste)
            //Senza questa riga, PDO potrebbe fallire silenziosamente, rendendo il debug molto difficile
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
        } catch(PDOException $exception) {
            echo "Errore di connessione al Database: " . $exception->getMessage();
        }
        // Restituisco l'oggetto PDO (o null se la connessione non è riuscita) che sarà usato dai Repository per eseguire query SQL in modo sicuro e centralizzato
        return $this->conn;
    }
}