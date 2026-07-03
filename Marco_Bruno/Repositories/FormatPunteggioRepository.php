<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/FormatPunteggio.php';

class FormatPunteggioRepository extends BaseRepository {
    public function getTable(): string { return "format_punteggio"; }
    public function getPrimaryKey(): string { return "id_format"; }

}