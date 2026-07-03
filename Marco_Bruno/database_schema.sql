-- Schema per Calcolatore Punti
-- 1. Tabelle senza chiavi esterne (indipendenti)
CREATE TABLE campionato (
    id_championship INT AUTO_INCREMENT PRIMARY KEY,
    nome_championship VARCHAR(255) NOT NULL,
    numero_scarti INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE classe (
    id_classe INT AUTO_INCREMENT PRIMARY KEY,
    tipo_classe VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE team (
    id_team INT AUTO_INCREMENT PRIMARY KEY,
    nome_team VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE format_punteggio (
    id_format INT AUTO_INCREMENT PRIMARY KEY,
    format VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabelle con dipendenze singole
CREATE TABLE round (
    id_round INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_campionato INT NOT NULL,
    nome_circuito VARCHAR(255) NOT NULL,
    ordine INT NOT NULL,
    FOREIGN KEY (fk_id_campionato) REFERENCES campionato(id_championship) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE points_map (
    id_points_map INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_format INT NOT NULL,
    posizione INT NOT NULL,
    punti FLOAT NOT NULL,
    FOREIGN KEY (fk_id_format) REFERENCES format_punteggio(id_format) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabella Macchina (Dipende da Team, Campionato e Classe)
CREATE TABLE numero_macchina (
    id_numero_macchina INT AUTO_INCREMENT PRIMARY KEY,
    numero_gara INT NOT NULL,
    modello VARCHAR(255) NOT NULL,
    fk_id_team INT NOT NULL,
    fk_id_campionato INT NOT NULL,
    fk_id_classe INT NOT NULL,
    FOREIGN KEY (fk_id_team) REFERENCES team(id_team) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_campionato) REFERENCES campionato(id_championship) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_classe) REFERENCES classe(id_classe) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabella Pilota (Dipende da Macchina, dato che hai scelto questo modello!)
CREATE TABLE pilota (
    id_pilota INT AUTO_INCREMENT PRIMARY KEY,
    nome_cognome VARCHAR(255) NOT NULL,
    fk_id_macchina INT NOT NULL,
    FOREIGN KEY (fk_id_macchina) REFERENCES numero_macchina(id_numero_macchina)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabella Sessione (Può avere un padre, tipo Qualifiche e Gara, ed è legata al Round)
CREATE TABLE sessione (
    id_sessione INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_round INT NOT NULL,
    tipo_sessione VARCHAR(100) NOT NULL,
    fk_id_format INT NOT NULL,
    fk_id_sessione_padre INT NULL,
    completata TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (fk_id_round) REFERENCES round(id_round) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_format) REFERENCES format_punteggio(id_format) ON DELETE RESTRICT,
    FOREIGN KEY (fk_id_sessione_padre) REFERENCES sessione(id_sessione) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabelle Risultati e Penalità (Dipendono da Sessione e Macchina)
CREATE TABLE risultato (
    id_risultato INT AUTO_INCREMENT PRIMARY KEY,
    fk_id_sessione INT NOT NULL,
    fk_id_numero_macchina INT NOT NULL,
    status_gara VARCHAR(10) NULL,
    posizione_arrivo INT NULL,
    punti_guadagnati FLOAT NOT NULL DEFAULT 0.0,
    FOREIGN KEY (fk_id_sessione) REFERENCES sessione(id_sessione) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_numero_macchina) REFERENCES numero_macchina(id_numero_macchina) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penalita (
    id_penalita INT AUTO_INCREMENT PRIMARY KEY,
    descrizione VARCHAR(255) NOT NULL,
    fk_id_sessione INT NOT NULL,
    fk_id_macchina INT NOT NULL,
    scalo_punti INT NOT NULL,
    FOREIGN KEY (fk_id_sessione) REFERENCES sessione(id_sessione) ON DELETE CASCADE,
    FOREIGN KEY (fk_id_macchina) REFERENCES numero_macchina(id_numero_macchina) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabella Utenti (Per autenticazione)
CREATE TABLE utenti (
    id_utente INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Inserimento utente amministratore di default (password: admin)
-- L'hash corrisponde a password_hash('admin', PASSWORD_DEFAULT)
INSERT INTO utenti (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

