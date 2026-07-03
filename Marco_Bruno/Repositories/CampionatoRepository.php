<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Campionato.php';

// Repository per leggere e scrivere campionati sul database.
// Estende BaseRepository per usare i metodi generici CRUD.
class CampionatoRepository extends BaseRepository {

    
    public function getTable(): string {
        return "campionato";
    }

    
    public function getPrimaryKey(): string {
        return "id_championship";
    }

    
}


