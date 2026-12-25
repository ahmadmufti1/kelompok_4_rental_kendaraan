<?php
declare(strict_types=1);

// Inheritance dan overriding memisahkan menu administrasi dari peran lain.
class AdminSistem extends Pengguna
{
    public function __construct(?int $idPengguna, string $nama, string $password)
    {
        parent::__construct($idPengguna, $nama, $password);
    }

    public function tampilkanMenu(): array
    {
        return ['Ringkasan admin' => '?halaman=dashboard', 'Verifikasi & pembayaran' => '?halaman=admin'];
    }
}
