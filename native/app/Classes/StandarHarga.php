<?php
declare(strict_types=1);

final class StandarHarga
{
    private string $kategori;
    private float $hargaPasar;

    public function __construct(string $kategori, float $hargaPasar)
    {
        if (trim($kategori) === '' || $hargaPasar <= 0) {
            throw new InvalidArgumentException('Standar harga harus memiliki kategori dan nominal positif.');
        }
        $this->kategori = $kategori;
        $this->hargaPasar = $hargaPasar;
    }

    public function getKategori(): string
    {
        return $this->kategori;
    }

    public function getHargaPasar(): float
    {
        return $this->hargaPasar;
    }

    public static function formatRupiah(float $nominal): string
    {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }
}
