<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/NumeroMacchina.php';

// Repository per leggere i numeri macchina.
class NumeroMacchinaRepository extends BaseRepository {
    public function getTable(): string { return "numero_macchina"; }
    public function getPrimaryKey(): string { return "id_numero_macchina"; }

}
