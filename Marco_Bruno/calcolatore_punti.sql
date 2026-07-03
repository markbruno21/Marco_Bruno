-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Creato il: Lug 03, 2026 alle 17:59
-- Versione del server: 10.4.32-MariaDB
-- Versione PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `calcolatore_punti`
--

-- --------------------------------------------------------

--
-- Struttura della tabella `campionato`
--

CREATE TABLE `campionato` (
  `id_championship` int(11) NOT NULL,
  `nome_championship` varchar(255) NOT NULL,
  `numero_scarti` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `campionato`
--

INSERT INTO `campionato` (`id_championship`, `nome_championship`, `numero_scarti`) VALUES
(10, 'Indycar Series', 0),
(15, 'F1 2026', 0),
(16, 'LOL', 1);

-- --------------------------------------------------------

--
-- Struttura della tabella `classe`
--

CREATE TABLE `classe` (
  `id_classe` int(11) NOT NULL,
  `tipo_classe` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `classe`
--

INSERT INTO `classe` (`id_classe`, `tipo_classe`) VALUES
(1, 'Formula 1'),
(5, 'gt3'),
(6, 'Indycar');

-- --------------------------------------------------------

--
-- Struttura della tabella `format_punteggio`
--

CREATE TABLE `format_punteggio` (
  `id_format` int(11) NOT NULL,
  `format` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `format_punteggio`
--

INSERT INTO `format_punteggio` (`id_format`, `format`) VALUES
(1, 'Gara '),
(2, 'Qualifica'),
(6, 'Gara F1');

-- --------------------------------------------------------

--
-- Struttura della tabella `numero_macchina`
--

CREATE TABLE `numero_macchina` (
  `id_numero_macchina` int(11) NOT NULL,
  `numero_gara` int(11) NOT NULL,
  `modello` varchar(255) NOT NULL,
  `fk_id_team` int(11) NOT NULL,
  `fk_id_campionato` int(11) NOT NULL,
  `fk_id_classe` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `numero_macchina`
--

INSERT INTO `numero_macchina` (`id_numero_macchina`, `numero_gara`, `modello`, `fk_id_team`, `fk_id_campionato`, `fk_id_classe`) VALUES
(1, 5, 'Ferrari SF90', 1, 10, 1),
(168, 1, 'MCL40', 35, 15, 5),
(169, 81, 'MCL40', 35, 15, 5),
(170, 63, 'W17', 36, 15, 5),
(171, 12, 'W17', 36, 15, 5),
(172, 3, 'RB22', 37, 15, 5),
(173, 6, 'RB22', 37, 15, 5),
(175, 16, 'SF-26', 38, 15, 5),
(177, 44, 'SF-26', 1, 15, 5),
(180, 23, 'FW48', 39, 15, 5),
(181, 55, 'FW48', 39, 15, 5),
(182, 30, 'Racing Bulls RB22', 40, 15, 5),
(183, 41, 'Racing Bulls RB22', 40, 15, 5),
(184, 14, 'AMR26', 41, 15, 5),
(185, 18, 'AMR26', 41, 15, 5),
(186, 31, 'VF-26', 42, 15, 5),
(187, 87, 'VF-26', 42, 15, 5),
(188, 27, 'Audi R26', 43, 15, 5),
(189, 5, 'Audi R26', 43, 15, 5),
(190, 10, 'A526', 44, 15, 5),
(191, 43, 'A526', 44, 15, 5),
(192, 11, 'Cadillac F1-26', 45, 15, 5),
(193, 77, 'Cadillac F1-26', 45, 15, 5);

-- --------------------------------------------------------

--
-- Struttura della tabella `penalita`
--

CREATE TABLE `penalita` (
  `id_penalita` int(11) NOT NULL,
  `descrizione` varchar(255) NOT NULL,
  `fk_id_sessione` int(11) NOT NULL,
  `fk_id_macchina` int(11) NOT NULL,
  `scalo_punti` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struttura della tabella `pilota`
--

CREATE TABLE `pilota` (
  `id_pilota` int(11) NOT NULL,
  `nome_cognome` varchar(255) NOT NULL,
  `fk_id_macchina` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `pilota`
--

INSERT INTO `pilota` (`id_pilota`, `nome_cognome`, `fk_id_macchina`) VALUES
(1, 'Sebastian Vettel', 1),
(168, 'Lando Norris', 168),
(169, 'Oscar Piastri', 169),
(170, 'George Russell', 170),
(171, 'Kimi Antonelli', 171),
(172, 'Max Verstappen', 172),
(173, 'Isack Hadjar', 173),
(175, 'Charles Leclerc', 175),
(177, 'Lewis Hamilton', 177),
(180, 'Alex Albon', 180),
(181, 'Carlos Sainz', 181),
(182, 'Liam Lawson', 182),
(183, 'Arvid Lindblad', 183),
(184, 'Fernando Alonso', 184),
(185, 'Lance Stroll', 185),
(186, 'Esteban Ocon', 186),
(187, 'Ollie Bearman', 187),
(188, 'Nico Hulkenberg', 188),
(189, 'Gabriel Bortoleto', 189),
(190, 'Pierre Gasly', 190),
(191, 'Franco Colapinto', 191),
(192, 'Sergio Perez', 192),
(193, 'Valtteri Bottas', 193);

-- --------------------------------------------------------

--
-- Struttura della tabella `points_map`
--

CREATE TABLE `points_map` (
  `id_points_map` int(11) NOT NULL,
  `fk_id_format` int(11) NOT NULL,
  `posizione` int(11) NOT NULL,
  `punti` float NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `points_map`
--

INSERT INTO `points_map` (`id_points_map`, `fk_id_format`, `posizione`, `punti`) VALUES
(1, 1, 1, 25),
(2, 1, 2, 18),
(3, 1, 3, 15),
(4, 1, 4, 12),
(5, 1, 5, 10),
(6, 1, 6, 8),
(7, 1, 7, 6),
(8, 1, 8, 4),
(9, 1, 9, 2),
(11, 1, 10, 1),
(12, 2, 1, 1),
(43, 6, 1, 25),
(44, 6, 2, 18),
(45, 6, 3, 15),
(46, 6, 4, 12),
(47, 6, 5, 10),
(48, 6, 6, 8),
(49, 6, 7, 6),
(50, 6, 8, 4),
(51, 6, 9, 2),
(52, 6, 10, 1);

-- --------------------------------------------------------

--
-- Struttura della tabella `risultato`
--

CREATE TABLE `risultato` (
  `id_risultato` int(11) NOT NULL,
  `fk_id_sessione` int(11) NOT NULL,
  `fk_id_numero_macchina` int(11) NOT NULL,
  `status_gara` varchar(10) DEFAULT NULL,
  `posizione_arrivo` int(11) DEFAULT NULL,
  `punti_guadagnati` float NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `risultato`
--

INSERT INTO `risultato` (`id_risultato`, `fk_id_sessione`, `fk_id_numero_macchina`, `status_gara`, `posizione_arrivo`, `punti_guadagnati`) VALUES
(1, 65, 169, NULL, 1, 25),
(2, 88, 169, NULL, 1, 25);

-- --------------------------------------------------------

--
-- Struttura della tabella `round`
--

CREATE TABLE `round` (
  `id_round` int(11) NOT NULL,
  `fk_id_campionato` int(11) NOT NULL,
  `nome_circuito` varchar(255) NOT NULL,
  `ordine` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `round`
--

INSERT INTO `round` (`id_round`, `fk_id_campionato`, `nome_circuito`, `ordine`) VALUES
(1, 10, 'Melbourne', 1),
(2, 10, 'Bahrain', 2),
(3, 10, 'Long Beach', 3),
(73, 15, 'Melbourne — Australian GP', 1),
(74, 15, 'Shanghai — Chinese GP', 2),
(75, 15, 'Suzuka — Japanese GP', 3),
(78, 15, 'Miami — Miami GP', 6),
(79, 15, 'Montreal — Canadian GP', 7),
(80, 15, 'Monte Carlo — Monaco GP', 8),
(81, 15, 'Barcelona — Spanish GP', 9),
(82, 15, 'Spielberg — Austrian GP', 10),
(83, 15, 'Silverstone — British GP', 11),
(84, 15, 'Spa-Francorchamps — Belgian GP', 12),
(85, 15, 'Budapest — Hungarian GP', 13),
(86, 15, 'Zandvoort — Dutch GP', 14),
(87, 15, 'Monza — Italian GP', 15),
(88, 15, 'Baku — Azerbaijan GP', 16),
(89, 15, 'Singapore — Singapore GP', 17),
(90, 15, 'Austin — United States GP', 18),
(91, 15, 'Mexico City — Mexican GP', 19),
(92, 15, 'Interlagos — São Paulo GP', 20),
(93, 15, 'Las Vegas — Las Vegas GP', 21),
(94, 15, 'Lusail — Qatar GP', 22),
(95, 15, 'Yas Marina — Abu Dhabi GP', 23),
(96, 15, 'Madring ', 24);

-- --------------------------------------------------------

--
-- Struttura della tabella `sessione`
--

CREATE TABLE `sessione` (
  `id_sessione` int(11) NOT NULL,
  `fk_id_round` int(11) NOT NULL,
  `tipo_sessione` varchar(100) NOT NULL,
  `fk_id_format` int(11) NOT NULL,
  `fk_id_sessione_padre` int(11) DEFAULT NULL,
  `completata` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `sessione`
--

INSERT INTO `sessione` (`id_sessione`, `fk_id_round`, `tipo_sessione`, `fk_id_format`, `fk_id_sessione_padre`, `completata`) VALUES
(65, 73, 'Gara', 6, NULL, 1),
(66, 74, 'Gara', 6, NULL, 0),
(67, 75, 'Gara', 6, NULL, 0),
(70, 78, 'Gara', 6, NULL, 0),
(71, 79, 'Gara', 6, NULL, 0),
(72, 80, 'Gara', 6, NULL, 0),
(73, 81, 'Gara', 6, NULL, 0),
(74, 82, 'Gara', 6, NULL, 0),
(75, 83, 'Gara', 6, NULL, 0),
(76, 84, 'Gara', 6, NULL, 0),
(77, 85, 'Gara', 6, NULL, 0),
(78, 86, 'Gara', 6, NULL, 0),
(79, 87, 'Gara', 6, NULL, 0),
(80, 88, 'Gara', 6, NULL, 0),
(81, 89, 'Gara', 6, NULL, 0),
(82, 90, 'Gara', 6, NULL, 0),
(83, 91, 'Gara', 6, NULL, 0),
(84, 92, 'Gara', 6, NULL, 0),
(85, 93, 'Gara', 6, NULL, 0),
(86, 94, 'Gara', 6, NULL, 0),
(87, 95, 'Gara', 6, NULL, 0),
(88, 73, 'Gara', 6, NULL, 1);

-- --------------------------------------------------------

--
-- Struttura della tabella `team`
--

CREATE TABLE `team` (
  `id_team` int(11) NOT NULL,
  `nome_team` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `team`
--

INSERT INTO `team` (`id_team`, `nome_team`) VALUES
(1, 'Ferrari'),
(35, 'McLaren'),
(36, 'Mercedes'),
(37, 'Red Bull'),
(38, 'Ferrari'),
(39, 'Williams'),
(40, 'Racing Bulls'),
(41, 'Aston Martin'),
(42, 'Haas'),
(43, 'Audi'),
(44, 'Alpine'),
(45, 'Cadillac');

-- --------------------------------------------------------

--
-- Struttura della tabella `utenti`
--

CREATE TABLE `utenti` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dump dei dati per la tabella `utenti`
--

INSERT INTO `utenti` (`id`, `username`, `password`) VALUES
(1, 'brene', '$2y$10$7bB8wfVXGW3uJhI6pQCfjuapeDNNCtFsBHL92tIyC.5Um3cysoBy2'),
(2, 'admin', '$2y$10$MlK4ClNLAbX.xOtTyALJwezlsDkVJrY.wW9zp06vMCSBwOlXQKMZy');

--
-- Indici per le tabelle scaricate
--

--
-- Indici per le tabelle `campionato`
--
ALTER TABLE `campionato`
  ADD PRIMARY KEY (`id_championship`);

--
-- Indici per le tabelle `classe`
--
ALTER TABLE `classe`
  ADD PRIMARY KEY (`id_classe`);

--
-- Indici per le tabelle `format_punteggio`
--
ALTER TABLE `format_punteggio`
  ADD PRIMARY KEY (`id_format`);

--
-- Indici per le tabelle `numero_macchina`
--
ALTER TABLE `numero_macchina`
  ADD PRIMARY KEY (`id_numero_macchina`),
  ADD KEY `fk_id_team` (`fk_id_team`),
  ADD KEY `fk_id_campionato` (`fk_id_campionato`),
  ADD KEY `fk_id_classe` (`fk_id_classe`);

--
-- Indici per le tabelle `penalita`
--
ALTER TABLE `penalita`
  ADD PRIMARY KEY (`id_penalita`),
  ADD KEY `fk_id_sessione` (`fk_id_sessione`),
  ADD KEY `fk_id_macchina` (`fk_id_macchina`);

--
-- Indici per le tabelle `pilota`
--
ALTER TABLE `pilota`
  ADD PRIMARY KEY (`id_pilota`),
  ADD KEY `fk_id_macchina` (`fk_id_macchina`);

--
-- Indici per le tabelle `points_map`
--
ALTER TABLE `points_map`
  ADD PRIMARY KEY (`id_points_map`),
  ADD KEY `fk_id_format` (`fk_id_format`);

--
-- Indici per le tabelle `risultato`
--
ALTER TABLE `risultato`
  ADD PRIMARY KEY (`id_risultato`),
  ADD KEY `fk_id_sessione` (`fk_id_sessione`),
  ADD KEY `fk_id_numero_macchina` (`fk_id_numero_macchina`);

--
-- Indici per le tabelle `round`
--
ALTER TABLE `round`
  ADD PRIMARY KEY (`id_round`),
  ADD KEY `fk_id_campionato` (`fk_id_campionato`);

--
-- Indici per le tabelle `sessione`
--
ALTER TABLE `sessione`
  ADD PRIMARY KEY (`id_sessione`),
  ADD KEY `fk_id_round` (`fk_id_round`),
  ADD KEY `fk_id_format` (`fk_id_format`),
  ADD KEY `fk_id_sessione_padre` (`fk_id_sessione_padre`);

--
-- Indici per le tabelle `team`
--
ALTER TABLE `team`
  ADD PRIMARY KEY (`id_team`);

--
-- Indici per le tabelle `utenti`
--
ALTER TABLE `utenti`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT per le tabelle scaricate
--

--
-- AUTO_INCREMENT per la tabella `campionato`
--
ALTER TABLE `campionato`
  MODIFY `id_championship` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT per la tabella `classe`
--
ALTER TABLE `classe`
  MODIFY `id_classe` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT per la tabella `format_punteggio`
--
ALTER TABLE `format_punteggio`
  MODIFY `id_format` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT per la tabella `numero_macchina`
--
ALTER TABLE `numero_macchina`
  MODIFY `id_numero_macchina` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=194;

--
-- AUTO_INCREMENT per la tabella `penalita`
--
ALTER TABLE `penalita`
  MODIFY `id_penalita` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT per la tabella `pilota`
--
ALTER TABLE `pilota`
  MODIFY `id_pilota` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=194;

--
-- AUTO_INCREMENT per la tabella `points_map`
--
ALTER TABLE `points_map`
  MODIFY `id_points_map` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT per la tabella `risultato`
--
ALTER TABLE `risultato`
  MODIFY `id_risultato` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT per la tabella `round`
--
ALTER TABLE `round`
  MODIFY `id_round` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT per la tabella `sessione`
--
ALTER TABLE `sessione`
  MODIFY `id_sessione` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT per la tabella `team`
--
ALTER TABLE `team`
  MODIFY `id_team` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT per la tabella `utenti`
--
ALTER TABLE `utenti`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Limiti per le tabelle scaricate
--

--
-- Limiti per la tabella `numero_macchina`
--
ALTER TABLE `numero_macchina`
  ADD CONSTRAINT `numero_macchina_ibfk_1` FOREIGN KEY (`fk_id_team`) REFERENCES `team` (`id_team`) ON DELETE CASCADE,
  ADD CONSTRAINT `numero_macchina_ibfk_2` FOREIGN KEY (`fk_id_campionato`) REFERENCES `campionato` (`id_championship`) ON DELETE CASCADE,
  ADD CONSTRAINT `numero_macchina_ibfk_3` FOREIGN KEY (`fk_id_classe`) REFERENCES `classe` (`id_classe`) ON DELETE CASCADE;

--
-- Limiti per la tabella `penalita`
--
ALTER TABLE `penalita`
  ADD CONSTRAINT `penalita_ibfk_1` FOREIGN KEY (`fk_id_sessione`) REFERENCES `sessione` (`id_sessione`) ON DELETE CASCADE,
  ADD CONSTRAINT `penalita_ibfk_2` FOREIGN KEY (`fk_id_macchina`) REFERENCES `numero_macchina` (`id_numero_macchina`) ON DELETE CASCADE;

--
-- Limiti per la tabella `pilota`
--
ALTER TABLE `pilota`
  ADD CONSTRAINT `pilota_ibfk_1` FOREIGN KEY (`fk_id_macchina`) REFERENCES `numero_macchina` (`id_numero_macchina`);

--
-- Limiti per la tabella `points_map`
--
ALTER TABLE `points_map`
  ADD CONSTRAINT `points_map_ibfk_1` FOREIGN KEY (`fk_id_format`) REFERENCES `format_punteggio` (`id_format`) ON DELETE CASCADE;

--
-- Limiti per la tabella `risultato`
--
ALTER TABLE `risultato`
  ADD CONSTRAINT `risultato_ibfk_1` FOREIGN KEY (`fk_id_sessione`) REFERENCES `sessione` (`id_sessione`) ON DELETE CASCADE,
  ADD CONSTRAINT `risultato_ibfk_2` FOREIGN KEY (`fk_id_numero_macchina`) REFERENCES `numero_macchina` (`id_numero_macchina`) ON DELETE CASCADE;

--
-- Limiti per la tabella `round`
--
ALTER TABLE `round`
  ADD CONSTRAINT `round_ibfk_1` FOREIGN KEY (`fk_id_campionato`) REFERENCES `campionato` (`id_championship`) ON DELETE CASCADE;

--
-- Limiti per la tabella `sessione`
--
ALTER TABLE `sessione`
  ADD CONSTRAINT `sessione_ibfk_1` FOREIGN KEY (`fk_id_round`) REFERENCES `round` (`id_round`) ON DELETE CASCADE,
  ADD CONSTRAINT `sessione_ibfk_2` FOREIGN KEY (`fk_id_format`) REFERENCES `format_punteggio` (`id_format`),
  ADD CONSTRAINT `sessione_ibfk_3` FOREIGN KEY (`fk_id_sessione_padre`) REFERENCES `sessione` (`id_sessione`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
