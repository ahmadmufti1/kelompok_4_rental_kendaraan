<?php
declare(strict_types=1);

class Kendaraan
{
    public const STATUS_VERIFIED = 'verified';

    // Encapsulation menjaga harga dan status kelayakan lewat akses terkontrol.
    private ?int $id;
    private int $idPenyedia;
    private string $nama;
    private string $kategori;
    private string $deskripsi;
    private string $transmisi;
    private int $jumlahKursi;
    private string $bahanBakar;
    private bool $akiLayak;
    private bool $bensinCukup;
    private bool $wiperLayak;
    private float $hargaSewa;
    private float $hargaPasar;
    private bool $tersedia;
    private bool $highlight;
    private string $statusVerifikasi;

    public function __construct(
        ?int $id,
        int $idPenyedia,
        string $nama,
        string $kategori,
        string $deskripsi,
        string $transmisi,
        int $jumlahKursi,
        string $bahanBakar,
        bool $akiLayak,
        bool $bensinCukup,
        bool $wiperLayak,
        float $hargaSewa,
        float $hargaPasar,
        bool $tersedia = true,
        bool $highlight = false,
        string $statusVerifikasi = 'pending'
    ) {
        if ($idPenyedia < 1 || trim($nama) === '' || trim($kategori) === '' || $jumlahKursi < 1) {
            throw new InvalidArgumentException('Identitas dan spesifikasi kendaraan wajib valid.');
        }
        if (!in_array($statusVerifikasi, ['pending', self::STATUS_VERIFIED, 'rejected'], true)) {
            throw new InvalidArgumentException('Status verifikasi tidak valid.');
        }
        $this->id = $id;
        $this->idPenyedia = $idPenyedia;
        $this->nama = trim($nama);
        $this->kategori = trim($kategori);
        $this->deskripsi = trim($deskripsi);
        $this->transmisi = trim($transmisi);
        $this->jumlahKursi = $jumlahKursi;
        $this->bahanBakar = trim($bahanBakar);
        $this->akiLayak = $akiLayak;
        $this->bensinCukup = $bensinCukup;
        $this->wiperLayak = $wiperLayak;
        $this->setHargaSewa($hargaSewa);
        if ($hargaPasar <= 0) {
            throw new InvalidArgumentException('Standar harga pasar harus lebih besar dari nol.');
        }
        $this->hargaPasar = $hargaPasar;
        $this->tersedia = $tersedia;
        $this->highlight = $highlight;
        $this->statusVerifikasi = $statusVerifikasi;
    }

    public function getId(): ?int { return $this->id; }
    public function getIdPenyedia(): int { return $this->idPenyedia; }
    public function getNama(): string { return $this->nama; }
    public function getKategori(): string { return $this->kategori; }
    public function getDeskripsi(): string { return $this->deskripsi; }
    public function getTransmisi(): string { return $this->transmisi; }
    public function getJumlahKursi(): int { return $this->jumlahKursi; }
    public function getBahanBakar(): string { return $this->bahanBakar; }
    public function isAkiLayak(): bool { return $this->akiLayak; }
    public function isBensinCukup(): bool { return $this->bensinCukup; }
    public function isWiperLayak(): bool { return $this->wiperLayak; }
    public function getHargaSewa(): float { return $this->hargaSewa; }
    public function getHargaPasar(): float { return $this->hargaPasar; }
    public function isTersedia(): bool { return $this->tersedia; }
    public function isHighlight(): bool { return $this->highlight; }
    public function getStatusVerifikasi(): string { return $this->statusVerifikasi; }

    public function setHargaSewa(float $hargaSewa): void
    {
        if ($hargaSewa <= 0) {
            throw new InvalidArgumentException('Harga sewa harus lebih besar dari nol.');
        }
        $this->hargaSewa = $hargaSewa;
    }

    public function setTersedia(bool $tersedia): void { $this->tersedia = $tersedia; }
    public function setStatusVerifikasi(string $status): void
    {
        if (!in_array($status, ['pending', self::STATUS_VERIFIED, 'rejected'], true)) {
            throw new InvalidArgumentException('Status verifikasi tidak valid.');
        }
        $this->statusVerifikasi = $status;
    }
}
