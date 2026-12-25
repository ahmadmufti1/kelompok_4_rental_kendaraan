<?php
declare(strict_types=1);

// Inheritance dan overriding menyediakan navigasi khusus pengelola rental.
class PenyediaJasa extends Pengguna
{
    public function __construct(?int $idPengguna, string $nama, string $password)
    {
        parent::__construct($idPengguna, $nama, $password);
    }

    public function tampilkanMenu(): array
    {
        return ['Dashboard rental' => '?halaman=dashboard', 'Tambah kendaraan' => '?halaman=kendaraan'];
    }
}
