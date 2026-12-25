<?php
declare(strict_types=1);

final class PenggunaFactory
{
    /** Membuat turunan Pengguna sesuai peran untuk mengaktifkan polymorphism menu. */
    public static function dariBaris(array $data): Pengguna
    {
        $class = match ($data['role']) {
            'wisatawan' => Wisatawan::class,
            'penyedia' => PenyediaJasa::class,
            'admin' => AdminSistem::class,
            default => throw new RuntimeException('Peran akun tidak dikenali.'),
        };
        return new $class((int) $data['id'], $data['name'], $data['password']);
    }
}
