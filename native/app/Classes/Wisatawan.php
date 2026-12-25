<?php
declare(strict_types=1);

// Inheritance: wisatawan mewarisi akun umum dan mengoverride menu sesuai perannya.
class Wisatawan extends Pengguna
{
    public function __construct(?int $idPengguna, string $nama, string $password)
    {
        parent::__construct($idPengguna, $nama, $password);
    }

    public function tampilkanMenu(): array
    {
        return ['Katalog' => '', 'Pesanan saya' => '?halaman=pesanan'];
    }

    // Parameter opsional memberi variasi pencarian tanpa overloading di PHP.
    /** @param Kendaraan[] $daftarKendaraan
     *  @return Kendaraan[]
     */
    public function cariKendaraan(array $daftarKendaraan, ?string $kategori = null, ?float $hargaMaks = null): array
    {
        return array_values(array_filter(
            $daftarKendaraan,
            static fn (Kendaraan $kendaraan): bool =>
                ($kategori === null || strcasecmp($kendaraan->getKategori(), $kategori) === 0)
                && ($hargaMaks === null || $kendaraan->getHargaSewa() <= $hargaMaks)
        ));
    }
}
