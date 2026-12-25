<?php
declare(strict_types=1);

// Abstraksi kontrak pembayaran agar alur booking tidak bergantung metode bayar.
interface IPembayaran
{
    public function prosesPembayaran(string $buktiBayar): void;

    public function perbaruiStatusPembayaran(): void;
}
