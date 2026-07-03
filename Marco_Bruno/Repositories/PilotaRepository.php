<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Pilota.php';

// Repository per leggere piloti dal database.
class PilotaRepository extends BaseRepository {

    // 1. Diciamo al papà su che tabella lavoriamo!
    public function getTable(): string {
        return "pilota";
    }

    // 2. Diciamo al papà qual è la chiave di questa tabella!
    public function getPrimaryKey(): string {
        return "id_pilota";
    }

    // 3. Facciamo il nostro lavoro
}

