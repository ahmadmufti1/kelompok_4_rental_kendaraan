<?php
declare(strict_types=1);

class Promo
{
    private string $kode;
    private float $persentaseDiskon;
    private string $berlakuSampai;
    private int $idPenyedia;
    private bool $aktif;

    public function __construct(string $kode, float $persentaseDiskon, string $berlakuSampai, int $idPenyedia, bool $aktif = true)
    {
        $tanggalKedaluwarsa = DateTimeImmutable::createFromFormat('!Y-m-d', $berlakuSampai);
        if (
            trim($kode) === ''
            || $persentaseDiskon <= 0
            || $persentaseDiskon > 100
            || $idPenyedia <= 0
            || !$tanggalKedaluwarsa
            || $tanggalKedaluwarsa->format('Y-m-d') !== $berlakuSampai
        ) {
            throw new InvalidArgumentException('Data promo tidak valid.');
        }
        $this->kode = strtoupper(trim($kode));
        $this->persentaseDiskon = $persentaseDiskon;
        $this->berlakuSampai = $berlakuSampai;
        $this->idPenyedia = $idPenyedia;
        $this->aktif = $aktif;
    }

    public function getKode(): string { return $this->kode; }
    public function getPersentaseDiskon(): float { return $this->persentaseDiskon; }

    public function isValid(?string $kode, string $tanggal, int $idPenyedia): bool
    {
        return $this->aktif
            && $kode !== null
            && hash_equals($this->kode, strtoupper(trim($kode)))
            && $idPenyedia === $this->idPenyedia
            && $tanggal <= $this->berlakuSampai;
    }
}
