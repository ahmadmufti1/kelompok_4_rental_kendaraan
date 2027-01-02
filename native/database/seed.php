<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

$db = Database::connection();
$db->beginTransaction();
try {
    $users = [
        [1, 'Alya Pratama', 'wisatawan@example.test', 'wisatawan', 'verified'],
        [2, 'Budi Santoso', 'penyedia@example.test', 'penyedia', 'verified'],
        [3, 'Citra Rental', 'pending@example.test', 'penyedia', 'pending'],
        [4, 'Admin Rental', 'admin@example.test', 'admin', 'verified'],
    ];
    $insertUser = $db->prepare('INSERT OR IGNORE INTO users (id, name, email, password, role, verification_status) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($users as [$id, $name, $email, $role, $verification]) {
        $insertUser->execute([$id, $name, $email, password_hash('rahasia123', PASSWORD_DEFAULT), $role, $verification]);
    }

    $standards = [
        ['City Car', 350000], ['MPV', 550000], ['SUV', 850000], ['Motor', 120000],
    ];
    $insertStandard = $db->prepare('INSERT OR IGNORE INTO market_standards (category, daily_price) VALUES (?, ?)');
    foreach ($standards as $standard) {
        $insertStandard->execute($standard);
    }

    $vehicles = [
        [1, 2, 'Toyota Avanza Veloz', 'MPV', 'Kabin lega, servis rutin, cocok untuk perjalanan keluarga.', 'Automatic', 7, 'Bensin', 1, 1, 1, 475000, 550000, 1, 1],
        [2, 2, 'Honda Brio Satya', 'City Car', 'Irit bahan bakar dan mudah diparkir di area kota.', 'Automatic', 5, 'Bensin', 1, 1, 1, 325000, 350000, 1, 1],
        [3, 2, 'Mitsubishi Xpander', 'MPV', 'Kondisi prima dengan ruang bagasi luas.', 'Automatic', 7, 'Bensin', 1, 1, 1, 500000, 550000, 1, 0],
        [4, 2, 'Honda Vario 160', 'Motor', 'Helm dua unit tersedia, pajak kendaraan aktif.', 'Automatic', 2, 'Bensin', 1, 1, 1, 95000, 120000, 1, 0],
        [5, 2, 'Toyota Innova Zenix', 'MPV', 'Kendaraan keluarga nyaman untuk perjalanan antarkota.', 'Automatic', 7, 'Hybrid', 1, 1, 1, 725000, 650000, 1, 1],
    ];
    $insertVehicle = $db->prepare('INSERT OR IGNORE INTO vehicles (id, provider_id, name, category, description, transmission, seats, fuel, battery_ok, fuel_ok, wiper_ok, daily_price, market_price, available, highlight) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    foreach ($vehicles as $vehicle) {
        $insertVehicle->execute($vehicle);
    }
    $insertPromo = $db->prepare('INSERT OR IGNORE INTO promos (code, discount_percent, valid_until, active, provider_id) VALUES (?, ?, ?, ?, ?)');
    $insertPromo->execute(['HEMAT10', 10, '2027-12-31', 1, 2]);
    $insertPromo->execute(['LIBUR15', 15, '2027-06-30', 1, 2]);
    $assignDemoPromos = $db->prepare('UPDATE promos SET provider_id = ? WHERE code = ? AND provider_id IS NULL');
    $assignDemoPromos->execute([2, 'HEMAT10']);
    $assignDemoPromos->execute([2, 'LIBUR15']);

    $pastStart = (new DateTimeImmutable('-10 days'))->format('Y-m-d');
    $pastEnd = (new DateTimeImmutable('-8 days'))->format('Y-m-d');
    $upcomingStart = (new DateTimeImmutable('+10 days'))->format('Y-m-d');
    $upcomingEnd = (new DateTimeImmutable('+12 days'))->format('Y-m-d');
    $insertBooking = $db->prepare('INSERT OR IGNORE INTO bookings (id, user_id, vehicle_id, start_date, end_date, duration_days, pickup_required, pickup_fee, total_cost, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insertBooking->execute([1, 1, 3, $pastStart, $pastEnd, 2, 0, 0, 1000000, 'completed']);
    $insertBooking->execute([2, 1, 1, $upcomingStart, $upcomingEnd, 2, 1, 50000, 1000000, 'confirmed']);
    $insertPayment = $db->prepare('INSERT OR IGNORE INTO payments (booking_id, method, status, proof_path) VALUES (?, ?, ?, ?)');
    $insertPayment->execute([1, 'Transfer Bank', 'paid', null]);
    $insertPayment->execute([2, 'QRIS', 'pending', null]);
    $db->commit();
    echo "Seed data berhasil dimuat. Akun demo menggunakan password: rahasia123" . PHP_EOL;
} catch (Throwable $exception) {
    $db->rollBack();
    throw $exception;
}
