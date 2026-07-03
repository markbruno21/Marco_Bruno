<?php
require_once __DIR__ . '/BaseRepository.php';
// Abbiamo bisogno di sapere come è fatto l'oggetto Team per poterlo ricostruire!
require_once __DIR__ . '/../classes/Team.php';

// Repository per i team. Usa BaseRepository per operazioni CRUD di base.
class TeamRepository extends BaseRepository {
     public function getTable(): string {
        return "team";
    }
    public function getPrimaryKey(): string {
        return "id_team";
    }
   
}
    

