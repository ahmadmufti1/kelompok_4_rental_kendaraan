<?php
declare(strict_types=1);

class Promo
{
    private string $kode;
    private float $persentaseDiskon;
    private string $berlakuSampai;
    private bool $aktif;

    public function __construct(string $kode, float $persentaseDiskon, string $berlakuSampai, bool $aktif = true)
    {
        if (trim($kode) === '' || $persentaseDiskon <= 0 || $persentaseDiskon > 100) {
            throw new InvalidArgumentException('Data promo tidak valid.');
        }
        $this->kode = strtoupper(trim($kode));
        $this->persentaseDiskon = $persentaseDiskon;
        $this->berlakuSampai = $berlakuSampai;
        $this->aktif = $aktif;
    }

    public function getKode(): string { return $this->kode; }
    public function getPersentaseDiskon(): float { return $this->persentaseDiskon; }

    public function isValid(?string $kode, string $tanggal): bool
    {
        return $this->aktif
            && $kode !== null
            && hash_equals($this->kode, strtoupper(trim($kode)))
            && $tanggal <= $this->berlakuSampai;
    }
}
