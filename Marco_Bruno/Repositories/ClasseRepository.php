<?php
require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../classes/Classe.php';

class ClasseRepository extends BaseRepository {

    
    public function getTable(): string {
        return "classe";
    }

    
    public function getPrimaryKey(): string {
        return "id_classe";
    }

    
}