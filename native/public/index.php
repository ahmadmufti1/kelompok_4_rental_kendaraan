<?php
declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'bootstrap.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('SEWAKITA');
    session_start();
}
$scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php')));
define('NATIVE_BASE_URL', $scriptDirectory === '/' || $scriptDirectory === '.' ? '' : rtrim($scriptDirectory, '/'));

$db = Database::connection();
$error = null;
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_csrf();
        $action = (string) ($_POST['action'] ?? '');
        switch ($action) {
            case 'login':
                $statement = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
                $statement->execute([trim((string) ($_POST['email'] ?? ''))]);
                $row = $statement->fetch();
                if (!$row || !PenggunaFactory::dariBaris($row)->login((string) ($_POST['password'] ?? ''))) {
                    throw new RuntimeException('Email atau password tidak sesuai.');
                }
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $row['id'];
                $_SESSION['flash'] = 'Selamat datang, ' . $row['name'] . '.';
                redirect(app_url());
            case 'logout':
                $_SESSION = [];
                session_regenerate_id(true);
                $_SESSION['flash'] = 'Anda telah keluar dari akun.';
                redirect(app_url());
            default:
                $userId = (int) ($_SESSION['user_id'] ?? 0);
                $statement = $db->prepare('SELECT * FROM users WHERE id = ?');
                $statement->execute([$userId]);
                $userRow = $statement->fetch();
                if (!$userRow) {
                    throw new RuntimeException('Silakan masuk terlebih dahulu untuk melanjutkan.');
                }
                $user = PenggunaFactory::dariBaris($userRow);

                if ($action === 'book' && $user instanceof Wisatawan) {
                    $db->exec('BEGIN IMMEDIATE');
                    try {
                        $vehicleQuery = $db->prepare('SELECT v.*, u.verification_status AS provider_verification_status FROM vehicles v JOIN users u ON u.id = v.provider_id WHERE v.id = ? AND v.available = 1 AND v.verification_status = ? AND u.verification_status = ?');
                        $vehicleQuery->execute([(int) ($_POST['vehicle_id'] ?? 0), Kendaraan::STATUS_VERIFIED, Kendaraan::STATUS_VERIFIED]);
                        $vehicleRow = $vehicleQuery->fetch();
                        if (!$vehicleRow) {
                            throw new RuntimeException('Kendaraan tidak tersedia atau rental belum terverifikasi.');
                        }
                        $vehicle = vehicle_from_row($vehicleRow);
                        $start = (string) ($_POST['start_date'] ?? '');
                        $end = (string) ($_POST['end_date'] ?? '');
                        $overlap = $db->prepare("SELECT COUNT(*) FROM bookings WHERE vehicle_id = ? AND status != 'cancelled' AND start_date <= ? AND end_date >= ?");
                        $overlap->execute([$vehicle->getId(), $end, $start]);
                        if ((int) $overlap->fetchColumn() > 0) {
                            throw new RuntimeException('Tanggal tersebut baru saja dipesan. Silakan pilih tanggal lain.');
                        }
                        $pickup = isset($_POST['pickup']);
                        $booking = new Pemesanan(
                            null,
                            (int) $user->getIdPengguna(),
                            $vehicle,
                            $start,
                            $end,
                            $pickup,
                            50000,
                            'confirmed'
                        );
                        $promoCode = trim((string) ($_POST['promo_code'] ?? ''));
                        if ($promoCode !== '') {
                            $promoQuery = $db->prepare('SELECT * FROM promos WHERE code = ? AND provider_id = ? AND active = 1 AND valid_until >= ?');
                            $promoQuery->execute([strtoupper($promoCode), $vehicle->getIdPenyedia(), $start]);
                            $promoRow = $promoQuery->fetch();
                            if (!$promoRow) {
                                throw new InvalidArgumentException('Kode promo tidak valid atau sudah kedaluwarsa.');
                            }
                            $promo = new Promo($promoRow['code'], (float) $promoRow['discount_percent'], $promoRow['valid_until'], (int) $promoRow['provider_id'], (bool) $promoRow['active']);
                            $booking->terapkanPromo($promo, $promoCode);
                        }
                        $insertBooking = $db->prepare('INSERT INTO bookings (user_id, vehicle_id, start_date, end_date, duration_days, pickup_required, pickup_fee, promo_code, total_cost, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $insertBooking->execute([
                            $user->getIdPengguna(), $vehicle->getId(), $booking->getTanggalMulai(), $booking->getTanggalSelesai(),
                            $booking->getDurasiHari(), $booking->isAntarJemput() ? 1 : 0, $pickup ? 50000 : 0,
                            $booking->getKodePromo(), $booking->getTotalBiaya(), $booking->getStatus(),
                        ]);
                        $bookingId = (int) $db->lastInsertId();
                        $payment = new Pembayaran($bookingId, (string) ($_POST['method'] ?? ''));
                        $insertPayment = $db->prepare('INSERT INTO payments (booking_id, method, status) VALUES (?, ?, ?)');
                        $insertPayment->execute([$payment->getIdPemesanan(), $payment->getMetode(), $payment->getStatusPembayaran()]);
                        $db->commit();
                    } catch (Throwable $exception) {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                        throw $exception;
                    }
                    $_SESSION['flash'] = 'Pemesanan dikonfirmasi. Silakan unggah bukti pembayaran.';
                    redirect(app_url(['halaman' => 'pesanan']));
                }

                if ($action === 'payment' && $user instanceof Wisatawan) {
                    $bookingId = (int) ($_POST['booking_id'] ?? 0);
                    $paymentQuery = $db->prepare("SELECT p.* FROM payments p JOIN bookings b ON b.id = p.booking_id WHERE p.booking_id = ? AND b.user_id = ? AND p.status = 'pending'");
                    $paymentQuery->execute([$bookingId, $user->getIdPengguna()]);
                    $paymentRow = $paymentQuery->fetch();
                    if (!$paymentRow) {
                        throw new RuntimeException('Pembayaran tidak ditemukan atau sudah lunas.');
                    }
                    $proof = upload_file('proof', 'uploads');
                    if ($proof === null) {
                        throw new InvalidArgumentException('Bukti pembayaran wajib diunggah.');
                    }
                    $payment = new Pembayaran((int) $paymentRow['booking_id'], $paymentRow['method'], $paymentRow['status'], $paymentRow['proof_path']);
                    $payment->prosesPembayaran($proof);
                    $update = $db->prepare('UPDATE payments SET proof_path = ?, updated_at = CURRENT_TIMESTAMP WHERE booking_id = ? AND status = ?');
                    $update->execute([$payment->getBuktiBayar(), $payment->getIdPemesanan(), 'pending']);
                    $_SESSION['flash'] = 'Bukti pembayaran berhasil dikirim dan menunggu verifikasi.';
                    redirect(app_url(['halaman' => 'pesanan']));
                }

                if ($action === 'review' && $user instanceof Wisatawan) {
                    $bookingId = (int) ($_POST['booking_id'] ?? 0);
                    $bookingQuery = $db->prepare("SELECT b.*, p.status AS payment_status FROM bookings b JOIN payments p ON p.booking_id = b.id WHERE b.id = ? AND b.user_id = ? AND b.status = 'completed' AND p.status = 'paid'");
                    $bookingQuery->execute([$bookingId, $user->getIdPengguna()]);
                    $bookingRow = $bookingQuery->fetch();
                    if (!$bookingRow) {
                        throw new RuntimeException('Ulasan hanya dapat ditulis untuk pesanan selesai dan lunas.');
                    }
                    $photo = upload_file('photo', 'uploads');
                    $review = new Ulasan(null, $bookingId, (int) $user->getIdPengguna(), (int) $bookingRow['vehicle_id'], (int) ($_POST['rating'] ?? 0), (string) ($_POST['comment'] ?? ''), $photo);
                    $insert = $db->prepare('INSERT INTO reviews (booking_id, user_id, vehicle_id, rating, comment, photo_path) VALUES (?, ?, ?, ?, ?, ?)');
                    $insert->execute([$review->getIdPemesanan(), $review->getIdWisatawan(), $review->getIdKendaraan(), $review->getRating(), $review->getKomentar(), $review->getFotoTestimoni()]);
                    $_SESSION['flash'] = 'Terima kasih, ulasan Anda telah diterbitkan.';
                    redirect(app_url(['halaman' => 'pesanan']));
                }

                if ($action === 'complete' && ($user instanceof PenyediaJasa || $user instanceof AdminSistem)) {
                    $sql = "UPDATE bookings SET status = 'completed' WHERE id = ? AND status = 'confirmed'";
                    $parameters = [(int) ($_POST['booking_id'] ?? 0)];
                    if ($user instanceof PenyediaJasa) {
                        $sql .= ' AND vehicle_id IN (SELECT id FROM vehicles WHERE provider_id = ?)';
                        $parameters[] = $user->getIdPengguna();
                    }
                    $complete = $db->prepare($sql);
                    $complete->execute($parameters);
                    if ($complete->rowCount() !== 1) {
                        throw new RuntimeException('Pesanan tidak ditemukan atau tidak dapat diselesaikan.');
                    }
                    $_SESSION['flash'] = 'Status pesanan diperbarui menjadi selesai.';
                    redirect(app_url(['halaman' => 'dashboard']));
                }

                if ($action === 'mark_paid' && $user instanceof AdminSistem) {
                    $paymentId = (int) ($_POST['booking_id'] ?? 0);
                    $paymentQuery = $db->prepare('SELECT * FROM payments WHERE booking_id = ? AND status = ?');
                    $paymentQuery->execute([$paymentId, 'pending']);
                    $paymentRow = $paymentQuery->fetch();
                    if (!$paymentRow || !$paymentRow['proof_path']) {
                        throw new RuntimeException('Unggahan bukti pembayaran belum tersedia.');
                    }
                    $payment = new Pembayaran((int) $paymentRow['booking_id'], $paymentRow['method'], $paymentRow['status'], $paymentRow['proof_path']);
                    $payment->perbaruiStatusPembayaran();
                    $update = $db->prepare('UPDATE payments SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE booking_id = ? AND status = ?');
                    $update->execute([$payment->getStatusPembayaran(), $payment->getIdPemesanan(), 'pending']);
                    $_SESSION['flash'] = 'Pembayaran berhasil diverifikasi.';
                    redirect(app_url(['halaman' => 'admin']));
                }

                if ($action === 'verify_provider' && $user instanceof AdminSistem) {
                    $verify = $db->prepare("UPDATE users SET verification_status = 'verified' WHERE id = ? AND role = 'penyedia'");
                    $verify->execute([(int) ($_POST['provider_id'] ?? 0)]);
                    if ($verify->rowCount() !== 1) {
                        throw new RuntimeException('Rental tidak ditemukan atau sudah terverifikasi.');
                    }
                    $_SESSION['flash'] = 'Rental berhasil diverifikasi.';
                    redirect(app_url(['halaman' => 'admin']));
                }

                if ($action === 'verify_vehicle' && $user instanceof AdminSistem) {
                    $verify = $db->prepare("UPDATE vehicles SET verification_status = 'verified' WHERE id = ? AND verification_status = 'pending'");
                    $verify->execute([(int) ($_POST['vehicle_id'] ?? 0)]);
                    if ($verify->rowCount() !== 1) {
                        throw new RuntimeException('Kendaraan tidak ditemukan atau sudah ditinjau.');
                    }
                    $_SESSION['flash'] = 'Kendaraan berhasil diverifikasi dan tampil di katalog.';
                    redirect(app_url(['halaman' => 'admin']));
                }

                if ($action === 'create_promo' && $user instanceof PenyediaJasa) {
                    $userCheck = $db->prepare('SELECT verification_status FROM users WHERE id = ?');
                    $userCheck->execute([$user->getIdPengguna()]);
                    if ($userCheck->fetchColumn() !== Kendaraan::STATUS_VERIFIED) {
                        throw new RuntimeException('Akun rental harus terverifikasi sebelum membuat kode promo.');
                    }
                    $promoCode = strtoupper(trim((string) ($_POST['code'] ?? '')));
                    if (!preg_match('/\A[A-Z0-9][A-Z0-9_-]{2,31}\z/', $promoCode)) {
                        throw new InvalidArgumentException('Kode promo harus terdiri dari 3–32 karakter: huruf, angka, tanda hubung, atau garis bawah.');
                    }
                    $discountInput = (string) ($_POST['discount_percent'] ?? '');
                    if (!is_numeric($discountInput)) {
                        throw new InvalidArgumentException('Persentase diskon harus berupa angka antara 0 dan 100.');
                    }
                    $discountPercent = (float) $discountInput;
                    if (!is_finite($discountPercent) || $discountPercent <= 0 || $discountPercent > 100) {
                        throw new InvalidArgumentException('Persentase diskon harus lebih dari 0 dan maksimal 100.');
                    }
                    $validUntil = (string) ($_POST['valid_until'] ?? '');
                    $expiryDate = DateTimeImmutable::createFromFormat('!Y-m-d', $validUntil);
                    if (!$expiryDate || $expiryDate->format('Y-m-d') !== $validUntil || $validUntil < date('Y-m-d')) {
                        throw new InvalidArgumentException('Tanggal kedaluwarsa harus hari ini atau tanggal mendatang.');
                    }
                    $promo = new Promo($promoCode, $discountPercent, $validUntil, (int) $user->getIdPengguna());
                    $insert = $db->prepare('INSERT INTO promos (code, discount_percent, valid_until, active, provider_id) VALUES (?, ?, ?, 1, ?)');
                    $insert->execute([$promo->getKode(), $promo->getPersentaseDiskon(), $validUntil, $user->getIdPengguna()]);
                    $_SESSION['flash'] = 'Kode promo berhasil dibuat untuk kendaraan Anda.';
                    redirect(app_url(['halaman' => 'dashboard']));
                }

                if ($action === 'add_vehicle' && $user instanceof PenyediaJasa) {
                    $userCheck = $db->prepare('SELECT verification_status FROM users WHERE id = ?');
                    $userCheck->execute([$user->getIdPengguna()]);
                    if ($userCheck->fetchColumn() !== Kendaraan::STATUS_VERIFIED) {
                        throw new RuntimeException('Akun rental harus terverifikasi sebelum menambahkan kendaraan.');
                    }
                    $category = trim((string) ($_POST['category'] ?? ''));
                    $standardQuery = $db->prepare('SELECT daily_price FROM market_standards WHERE category = ?');
                    $standardQuery->execute([$category]);
                    $marketPrice = $standardQuery->fetchColumn();
                    if ($marketPrice === false) {
                        throw new InvalidArgumentException('Kategori kendaraan tidak dikenal.');
                    }
                    $vehicle = new Kendaraan(
                        null,
                        (int) $user->getIdPengguna(),
                        (string) ($_POST['name'] ?? ''),
                        $category,
                        (string) ($_POST['description'] ?? ''),
                        (string) ($_POST['transmission'] ?? ''),
                        (int) ($_POST['seats'] ?? 0),
                        (string) ($_POST['fuel'] ?? ''),
                        isset($_POST['battery_ok']),
                        isset($_POST['fuel_ok']),
                        isset($_POST['wiper_ok']),
                        (float) ($_POST['daily_price'] ?? 0),
                        (float) $marketPrice,
                        true,
                        isset($_POST['highlight']),
                        'pending'
                    );
                    $insert = $db->prepare('INSERT INTO vehicles (provider_id, name, category, description, transmission, seats, fuel, battery_ok, fuel_ok, wiper_ok, daily_price, market_price, available, highlight, verification_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?)');
                    $insert->execute([
                        $vehicle->getIdPenyedia(), $vehicle->getNama(), $vehicle->getKategori(), $vehicle->getDeskripsi(),
                        $vehicle->getTransmisi(), $vehicle->getJumlahKursi(), $vehicle->getBahanBakar(),
                        $vehicle->isAkiLayak() ? 1 : 0, $vehicle->isBensinCukup() ? 1 : 0, $vehicle->isWiperLayak() ? 1 : 0,
                        $vehicle->getHargaSewa(), $vehicle->getHargaPasar(), $vehicle->isHighlight() ? 1 : 0, 'pending',
                    ]);
                    $_SESSION['flash'] = 'Kendaraan ditambahkan dan menunggu verifikasi admin sebelum tampil di katalog.';
                    redirect(app_url(['halaman' => 'dashboard']));
                }

                throw new RuntimeException('Aksi tidak dikenali atau Anda tidak memiliki akses.');
        }
    }
} catch (PDOException $exception) {
    if (str_contains($exception->getMessage(), 'UNIQUE constraint failed: promos.code')) {
        $error = 'Kode promo sudah digunakan. Silakan pilih kode lain.';
    } elseif (str_contains($exception->getMessage(), 'UNIQUE constraint failed: reviews.booking_id')) {
        $error = 'Ulasan untuk pemesanan ini sudah pernah dikirim.';
    } else {
        error_log($exception->__toString());
        $error = 'Data tidak dapat disimpan saat ini. Periksa input atau coba beberapa saat lagi.';
    }
} catch (InvalidArgumentException | RuntimeException $exception) {
    $error = $exception->getMessage();
}

$userId = (int) ($_SESSION['user_id'] ?? 0);
$userQuery = $db->prepare('SELECT * FROM users WHERE id = ?');
$userQuery->execute([$userId]);
$userRow = $userQuery->fetch();
$user = $userRow ? PenggunaFactory::dariBaris($userRow) : null;

$page = (string) ($_GET['halaman'] ?? 'katalog');
$allowedPages = ['katalog', 'pesanan', 'dashboard', 'kendaraan', 'admin'];
if (!in_array($page, $allowedPages, true)) {
    $page = 'katalog';
}
if (($page === 'pesanan' && !$user instanceof Wisatawan)
    || ($page === 'dashboard' && !($user instanceof PenyediaJasa || $user instanceof AdminSistem))
    || ($page === 'kendaraan' && !$user instanceof PenyediaJasa)
    || ($page === 'admin' && !$user instanceof AdminSistem)) {
    $error = $error ?? 'Halaman tersebut tidak tersedia untuk peran akun Anda.';
    $page = 'katalog';
}

ob_start();
require NATIVE_ROOT . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . $page . '.php';
$content = (string) ob_get_clean();
require NATIVE_ROOT . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR . 'layout.php';

/** Membuat objek kendaraan dari hasil PDO agar tipe domain dipakai konsisten. */
function vehicle_from_row(array $row): Kendaraan
{
    return new Kendaraan(
        (int) $row['id'], (int) $row['provider_id'], $row['name'], $row['category'], $row['description'],
        $row['transmission'], (int) $row['seats'], $row['fuel'], (bool) $row['battery_ok'], (bool) $row['fuel_ok'],
        (bool) $row['wiper_ok'], (float) $row['daily_price'], (float) $row['market_price'], (bool) $row['available'],
        (bool) $row['highlight'], (string) ($row['verification_status'] ?? 'pending')
    );
}
