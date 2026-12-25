<?php
declare(strict_types=1);

class Ulasan
{
    private ?int $id;
    private int $idPemesanan;
    private int $idWisatawan;
    private int $idKendaraan;
    private int $rating;
    private string $komentar;
    private ?string $fotoTestimoni;

    public function __construct(?int $id, int $idPemesanan, int $idWisatawan, int $idKendaraan, int $rating, string $komentar, ?string $fotoTestimoni = null)
    {
        if ($idPemesanan < 1 || $idWisatawan < 1 || $idKendaraan < 1) {
            throw new InvalidArgumentException('Referensi ulasan tidak valid.');
        }
        $this->id = $id;
        $this->idPemesanan = $idPemesanan;
        $this->idWisatawan = $idWisatawan;
        $this->idKendaraan = $idKendaraan;
        $this->setRating($rating);
        $this->setKomentar($komentar);
        $this->fotoTestimoni = $fotoTestimoni;
    }

    public function getId(): ?int { return $this->id; }
    public function getIdPemesanan(): int { return $this->idPemesanan; }
    public function getIdWisatawan(): int { return $this->idWisatawan; }
    public function getIdKendaraan(): int { return $this->idKendaraan; }
    public function getRating(): int { return $this->rating; }
    public function getKomentar(): string { return $this->komentar; }
    public function getFotoTestimoni(): ?string { return $this->fotoTestimoni; }

    public function setRating(int $rating): void
    {
        if ($rating < 1 || $rating > 5) {
            throw new InvalidArgumentException('Rating harus antara 1 sampai 5.');
        }
        $this->rating = $rating;
    }

    public function setKomentar(string $komentar): void
    {
        $komentar = trim($komentar);
        if ($komentar === '' || strlen($komentar) > 1000) {
            throw new InvalidArgumentException('Komentar wajib diisi dan maksimal 1.000 karakter.');
        }
        $this->komentar = $komentar;
    }
}
