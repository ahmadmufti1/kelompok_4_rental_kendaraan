<?php
declare(strict_types=1);

class Pembayaran implements IPembayaran
{
    // Satu objek pembayaran merujuk satu pemesanan; status dimulai pending.
    private int $idPemesanan;
    private string $metode;
    private string $statusPembayaran = 'pending';
    private ?string $buktiBayar = null;

    public function __construct(int $idPemesanan, string $metode, string $statusPembayaran = 'pending', ?string $buktiBayar = null)
    {
        if ($idPemesanan < 1 || !in_array($metode, ['QRIS', 'Transfer Bank', 'E-Wallet'], true)) {
            throw new InvalidArgumentException('Data pembayaran tidak valid.');
        }
        if (!in_array($statusPembayaran, ['pending', 'paid'], true)) {
            throw new InvalidArgumentException('Status pembayaran tidak valid.');
        }
        $this->idPemesanan = $idPemesanan;
        $this->metode = $metode;
        $this->statusPembayaran = $statusPembayaran;
        $this->buktiBayar = $buktiBayar;
    }

    public function getIdPemesanan(): int
    {
        return $this->idPemesanan;
    }

    public function getMetode(): string
    {
        return $this->metode;
    }

    public function getStatusPembayaran(): string
    {
        return $this->statusPembayaran;
    }

    public function getBuktiBayar(): ?string
    {
        return $this->buktiBayar;
    }

    public function prosesPembayaran(string $buktiBayar): void
    {
        if (trim($buktiBayar) === '') {
            throw new InvalidArgumentException('Bukti pembayaran wajib diunggah.');
        }
        $this->buktiBayar = $buktiBayar;
        $this->statusPembayaran = 'pending';
    }

    public function perbaruiStatusPembayaran(): void
    {
        $this->statusPembayaran = 'paid';
    }
}
