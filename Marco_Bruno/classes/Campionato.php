<?php

// Classe che rappresenta un campionato.
// Contiene il nome del campionato e il numero di scarti consentiti.
class Championship
{
    private int $id_championship;
    private string $nome_championship;
    private int $numero_scarti;
    public function __construct(int $id_championship, string $nome_championship, int $numero_scarti) {
        $this->id_championship = $id_championship;
        $this->setNomeChampionship($nome_championship);
        $this->setNumeroScarti($numero_scarti);
    }
    public function getIdChampionship(): int {
        return $this->id_championship;
    }
    public function getNomeChampionship(): string {
        return $this->nome_championship;
    }
    public function getNumeroScarti(): int {
        return $this->numero_scarti;
    }
    public function setNomeChampionship(string $nome_championship): void {
        $this->nome_championship = $nome_championship;
    }
    public function setNumeroScarti(int $numero_scarti): void {
        if ($numero_scarti < 0) {
            throw new Exception("Il numero di scarti non può essere negativo.");
        }
        if ($numero_scarti > 10) {
            throw new Exception("Il numero di scarti non può essere maggiore di 10.");
        }
        $this->numero_scarti = $numero_scarti;
    }
}
