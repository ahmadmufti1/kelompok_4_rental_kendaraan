<?php
declare(strict_types=1);

class Pemesanan
{
    // Booking langsung berstatus confirmed setelah pemeriksaan ketersediaan lolos.
    private ?int $id;
    private int $idWisatawan;
    private Kendaraan $kendaraan;
    private string $tanggalMulai;
    private string $tanggalSelesai;
    private int $durasiHari;
    private bool $antarJemput;
    private float $biayaAntarJemput;
    private float $totalBiaya;
    private string $status;
    private ?string $kodePromo;

    public function __construct(
        ?int $id,
        int $idWisatawan,
        Kendaraan $kendaraan,
        string $tanggalMulai,
        string $tanggalSelesai,
        bool $antarJemput = false,
        float $biayaAntarJemput = 0,
        string $status = 'confirmed',
        ?string $kodePromo = null
    ) {
        if ($idWisatawan < 1 || !$kendaraan->isTersedia()) {
            throw new RuntimeException('Kendaraan sedang tidak tersedia untuk dipesan.');
        }
        $mulai = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalMulai);
        $selesai = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalSelesai);
        if (!$mulai || !$selesai || $mulai->format('Y-m-d') !== $tanggalMulai || $selesai->format('Y-m-d') !== $tanggalSelesai
            || $mulai < new DateTimeImmutable('today') || $selesai < $mulai) {
            throw new InvalidArgumentException('Rentang tanggal pemesanan tidak valid.');
        }
        if ($biayaAntarJemput < 0 || !in_array($status, ['confirmed', 'completed', 'cancelled'], true)) {
            throw new InvalidArgumentException('Opsi atau status pemesanan tidak valid.');
        }
        $this->id = $id;
        $this->idWisatawan = $idWisatawan;
        $this->kendaraan = $kendaraan;
        $this->tanggalMulai = $tanggalMulai;
        $this->tanggalSelesai = $tanggalSelesai;
        $this->durasiHari = max(1, (int) $mulai->diff($selesai)->days);
        $this->antarJemput = $antarJemput;
        $this->biayaAntarJemput = $antarJemput ? $biayaAntarJemput : 0;
        $this->totalBiaya = $this->hitungTotalBiaya();
        $this->status = $status;
        $this->kodePromo = $kodePromo;
    }

    public function getId(): ?int { return $this->id; }
    public function getIdWisatawan(): int { return $this->idWisatawan; }
    public function getKendaraan(): Kendaraan { return $this->kendaraan; }
    public function getTanggalMulai(): string { return $this->tanggalMulai; }
    public function getTanggalSelesai(): string { return $this->tanggalSelesai; }
    public function getDurasiHari(): int { return $this->durasiHari; }
    public function isAntarJemput(): bool { return $this->antarJemput; }
    public function getTotalBiaya(): float { return $this->totalBiaya; }
    public function getStatus(): string { return $this->status; }
    public function getKodePromo(): ?string { return $this->kodePromo; }

    public function hitungTotalBiaya(): float
    {
        return ($this->durasiHari * $this->kendaraan->getHargaSewa()) + $this->biayaAntarJemput;
    }

    public function terapkanPromo(Promo $promo, string $kode): float
    {
        if (!$promo->isValid($kode, $this->tanggalMulai, $this->kendaraan->getIdPenyedia())) {
            throw new InvalidArgumentException('Kode promo tidak valid atau sudah kedaluwarsa.');
        }
        $this->kodePromo = $promo->getKode();
        $this->totalBiaya = $this->hitungTotalBiaya() * (1 - $promo->getPersentaseDiskon() / 100);
        return $this->totalBiaya;
    }
}
