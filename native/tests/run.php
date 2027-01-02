<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Gagal: ' . $message);
    }
}

function expect_exception(callable $callback, string $message): void
{
    try {
        $callback();
    } catch (InvalidArgumentException | RuntimeException) {
        return;
    }
    throw new RuntimeException('Seharusnya melempar exception: ' . $message);
}

$hash = password_hash('rahasia123', PASSWORD_DEFAULT);
$traveler = new Wisatawan(1, 'Alya', $hash);
$provider = new PenyediaJasa(2, 'Rental', $hash);
$admin = new AdminSistem(4, 'Admin', $hash);
check(isset($traveler->tampilkanMenu()['Katalog']), 'menu wisatawan');
check(isset($provider->tampilkanMenu()['Tambah kendaraan']), 'menu penyedia');
check(isset($admin->tampilkanMenu()['Verifikasi & pembayaran']), 'menu admin');
check($traveler->login('rahasia123'), 'verifikasi password hash');
expect_exception(static fn () => new Wisatawan(null, 'Nama', '123'), 'password minimal enam karakter');

$vehicle = new Kendaraan(null, 2, 'City Car', 'City Car', '', 'Automatic', 5, 'Bensin', true, true, true, 300000, 350000);
$start = (new DateTimeImmutable('+2 days'))->format('Y-m-d');
$end = (new DateTimeImmutable('+4 days'))->format('Y-m-d');
$booking = new Pemesanan(null, 1, $vehicle, $start, $end, true, 50000);
check($booking->getDurasiHari() === 2, 'durasi hari dihitung dari tanggal');
check($booking->hitungTotalBiaya() === 650000.0, 'biaya sewa dan antar-jemput');
check($booking->terapkanPromo(new Promo('HEMAT10', 10, '2099-12-31', 2), 'HEMAT10') === 585000.0, 'diskon promo diterapkan');
expect_exception(static fn () => $booking->terapkanPromo(new Promo('VALID', 10, '2099-12-31', 2), 'SALAH'), 'kode promo tidak valid');
expect_exception(static fn () => $booking->terapkanPromo(new Promo('HEMAT10', 10, '2099-12-31', 3), 'HEMAT10'), 'promo hanya berlaku untuk kendaraan milik penyedianya');
expect_exception(static fn () => $booking->terapkanPromo(new Promo('KEDALUWARSA', 10, '2020-01-01', 2), 'KEDALUWARSA'), 'promo kedaluwarsa tidak dapat digunakan');
expect_exception(static fn () => new Promo('INVALID', 10, '2027-02-30', 2), 'tanggal kedaluwarsa harus valid');
expect_exception(static fn () => new Ulasan(null, 1, 1, 1, 6, 'Ulasan'), 'rating dibatasi 1 hingga 5');
expect_exception(static fn () => new Pemesanan(null, 1, new Kendaraan(null, 2, 'Kosong', 'City Car', '', 'Automatic', 5, 'Bensin', true, true, true, 300000, 350000, false), $start, $end), 'kendaraan tidak tersedia');
check(count($traveler->cariKendaraan([$vehicle], 'City Car', 350000)) === 1, 'pencarian opsional kategori dan harga');

$db = Database::connection();
$query = $db->prepare('SELECT COUNT(*) FROM vehicles WHERE verification_status = ?');
$query->execute([Kendaraan::STATUS_VERIFIED]);
check((int) $query->fetchColumn() >= 4, 'seed kendaraan terverifikasi');
$promoOwner = $db->prepare('SELECT provider_id FROM promos WHERE code = ?');
$promoOwner->execute(['HEMAT10']);
check((int) $promoOwner->fetchColumn() === 2, 'promo demo terkait ke penyedia');
$providerPromo = $db->prepare('SELECT COUNT(*) FROM promos WHERE code = ? AND provider_id = ?');
$providerPromo->execute(['HEMAT10', 3]);
check((int) $providerPromo->fetchColumn() === 0, 'promo penyedia tidak tampak sebagai promo penyedia lain');
$db->exec('BEGIN IMMEDIATE');
check($db->inTransaction(), 'PDO mengenali transaksi SQLite sebelum cek ketersediaan');
$db->rollBack();
echo "Semua pemeriksaan domain dan SQLite berhasil." . PHP_EOL;
