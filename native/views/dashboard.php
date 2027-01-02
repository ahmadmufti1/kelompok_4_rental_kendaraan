<?php
/** @var PDO $db */
/** @var PenyediaJasa|AdminSistem $user */

if ($user instanceof PenyediaJasa):
?>
    <?php
    $providerId = (int) $user->getIdPengguna();
    $vehicleQuery = $db->prepare('SELECT v.*, u.verification_status AS provider_verification_status FROM vehicles v JOIN users u ON u.id = v.provider_id WHERE v.provider_id = ? ORDER BY v.created_at DESC');
    $vehicleQuery->execute([$providerId]);
    $providerVehicles = $vehicleQuery->fetchAll();
    $bookingQuery = $db->prepare('SELECT b.*, v.name AS vehicle_name, u.name AS customer_name, p.status AS payment_status, p.method FROM bookings b JOIN vehicles v ON v.id = b.vehicle_id JOIN users u ON u.id = b.user_id JOIN payments p ON p.booking_id = b.id WHERE v.provider_id = ? ORDER BY b.created_at DESC');
    $bookingQuery->execute([$providerId]);
    $providerBookings = $bookingQuery->fetchAll();
    $promoQuery = $db->prepare('SELECT code, discount_percent, valid_until, active FROM promos WHERE provider_id = ? ORDER BY valid_until DESC, code');
    $promoQuery->execute([$providerId]);
    $providerPromos = $promoQuery->fetchAll();
    $verificationQuery = $db->prepare('SELECT verification_status FROM users WHERE id = ?');
    $verificationQuery->execute([$providerId]);
    $verificationStatus = $verificationQuery->fetchColumn();
    ?>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Panel penyedia jasa</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Dashboard rental</h1>
    </div>
    <?php if ($verificationStatus !== Kendaraan::STATUS_VERIFIED): ?>
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Status akun rental: <strong><?= e(ucfirst($verificationStatus)) ?></strong>. Admin perlu memverifikasi akun sebelum kendaraan dapat tampil di katalog.</div>
    <?php endif; ?>
    <section class="mb-8">
        <h2 class="mb-3 text-lg font-bold text-slate-900">Kode promo Anda</h2>
        <?php if ($verificationStatus === Kendaraan::STATUS_VERIFIED): ?>
            <form method="post" action="<?= e(app_url(['halaman' => 'dashboard'])) ?>" class="mb-4 grid gap-3 rounded-lg border border-stone-200 bg-white p-4 sm:grid-cols-3">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_promo">
                <label class="text-sm font-medium text-slate-700">Kode promo
                    <input name="code" required minlength="3" maxlength="32" pattern="[A-Za-z0-9][A-Za-z0-9_-]{2,31}" placeholder="Contoh: HEMAT10" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                </label>
                <label class="text-sm font-medium text-slate-700">Diskon (%)
                    <input name="discount_percent" type="number" min="0.01" max="100" step="0.01" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                </label>
                <label class="text-sm font-medium text-slate-700">Berlaku sampai
                    <input name="valid_until" type="date" min="<?= e(date('Y-m-d')) ?>" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm">
                </label>
                <p class="text-xs text-slate-500 sm:col-span-3">Kode ini hanya berlaku untuk pemesanan kendaraan milik Anda. Kode promo harus unik di seluruh website.</p>
                <button class="rounded-md bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900 sm:col-span-3 sm:justify-self-start" type="submit">Buat kode promo</button>
            </form>
        <?php else: ?>
            <p class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Akun rental perlu terverifikasi sebelum dapat membuat kode promo.</p>
        <?php endif; ?>
        <?php if (!$providerPromos): ?>
            <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Anda belum memiliki kode promo.</p>
        <?php else: ?>
            <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
                <table class="w-full min-w-[32rem] text-left text-sm">
                    <thead class="bg-stone-100 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Diskon</th><th class="px-4 py-3">Berlaku sampai</th><th class="px-4 py-3">Status</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                    <?php foreach ($providerPromos as $promo): ?>
                        <?php $isExpired = $promo['valid_until'] < date('Y-m-d'); ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold"><?= e($promo['code']) ?></td>
                            <td class="px-4 py-3"><?= e($promo['discount_percent']) ?>%</td>
                            <td class="px-4 py-3"><?= e($promo['valid_until']) ?></td>
                            <td class="px-4 py-3"><?= !$promo['active'] ? 'Nonaktif' : ($isExpired ? 'Kedaluwarsa' : 'Aktif') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section class="mb-8">
        <h2 class="mb-3 text-lg font-bold text-slate-900">Kendaraan terdaftar</h2>
        <?php if (!$providerVehicles): ?>
            <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Belum ada kendaraan. Tambahkan dari menu Tambah kendaraan.</p>
        <?php else: ?>
            <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
                <table class="w-full min-w-[42rem] text-left text-sm">
                    <thead class="bg-stone-100 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Kendaraan</th><th class="px-4 py-3">Tarif / hari</th><th class="px-4 py-3">Verifikasi</th><th class="px-4 py-3">Kondisi</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                    <?php foreach ($providerVehicles as $vehicle): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= e($vehicle['name']) ?><span class="block text-xs font-normal text-slate-500"><?= e($vehicle['category']) ?></span></td>
                            <td class="px-4 py-3"><?= e(StandarHarga::formatRupiah((float) $vehicle['daily_price'])) ?></td>
                            <td class="px-4 py-3"><?= e(ucfirst($vehicle['verification_status'])) ?></td>
                            <td class="px-4 py-3 text-xs"><?= $vehicle['battery_ok'] && $vehicle['fuel_ok'] && $vehicle['wiper_ok'] ? 'Aki, bensin, wiper OK' : 'Pemeriksaan dibutuhkan' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <section>
        <h2 class="mb-3 text-lg font-bold text-slate-900">Pemesanan masuk</h2>
        <?php if (!$providerBookings): ?>
            <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Belum ada pesanan untuk kendaraan rental Anda.</p>
        <?php else: ?>
            <div class="space-y-3">
            <?php foreach ($providerBookings as $booking): ?>
                <article class="flex flex-col justify-between gap-4 rounded-lg border border-stone-200 bg-white p-4 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="font-semibold text-slate-900"><?= e($booking['vehicle_name']) ?> · <?= e($booking['customer_name']) ?></h3>
                        <p class="mt-1 text-sm text-slate-600"><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?> · <?= e(StandarHarga::formatRupiah((float) $booking['total_cost'])) ?></p>
                        <p class="mt-1 text-xs text-slate-500">Status pesanan: <?= e($booking['status']) ?> · Pembayaran: <?= e($booking['payment_status']) ?> (<?= e($booking['method']) ?>)</p>
                    </div>
                    <?php if ($booking['status'] === 'confirmed'): ?>
                        <form method="post" action="<?= e(app_url()) ?>">
                            <?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                            <button class="rounded-md border border-slate-300 px-3 py-2 text-sm font-semibold hover:bg-stone-50" type="submit">Tandai selesai</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php
    $counts = [
        'Kendaraan tersedia' => scalar_query($db, "SELECT COUNT(*) FROM vehicles v JOIN users u ON u.id = v.provider_id WHERE v.available = 1 AND v.verification_status = 'verified' AND u.verification_status = 'verified'"),
        'Rental menunggu verifikasi' => scalar_query($db, "SELECT COUNT(*) FROM users WHERE role = 'penyedia' AND verification_status = 'pending'"),
        'Pembayaran menunggu' => scalar_query($db, "SELECT COUNT(*) FROM payments WHERE status = 'pending'"),
    ];
    ?>
    <div class="mb-6">
        <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Panel admin</p>
        <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Ringkasan sistem</h1>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <?php foreach ($counts as $label => $count): ?>
            <div class="rounded-lg border border-stone-200 bg-white p-5"><p class="text-sm text-slate-500"><?= e($label) ?></p><p class="mt-2 text-3xl font-bold text-slate-900"><?= e($count) ?></p></div>
        <?php endforeach; ?>
    </div>
    <a href="<?= e(app_url(['halaman' => 'admin'])) ?>" class="mt-6 inline-block rounded-md bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900">Kelola verifikasi & pembayaran</a>
<?php endif; ?>
