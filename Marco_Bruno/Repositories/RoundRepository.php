<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Round.php';

// Repository per leggere i round dal database.
class RoundRepository extends BaseRepository {
    public function getTable(): string { return "round"; }
    public function getPrimaryKey(): string { return "id_round"; }

}
