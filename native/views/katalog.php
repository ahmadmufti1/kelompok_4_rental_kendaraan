<?php
/** @var PDO $db */
/** @var Pengguna|null $user */

$category = trim((string) ($_GET['kategori'] ?? ''));
$maxPriceInput = trim((string) ($_GET['harga_maks'] ?? ''));
$params = [Kendaraan::STATUS_VERIFIED, Kendaraan::STATUS_VERIFIED];
$sql = 'SELECT v.*, u.verification_status AS provider_verification_status FROM vehicles v JOIN users u ON u.id = v.provider_id WHERE u.verification_status = ? AND v.verification_status = ? AND v.available = 1';
if ($category !== '') {
    $sql .= ' AND v.category = ?';
    $params[] = $category;
}
if ($maxPriceInput !== '' && is_numeric($maxPriceInput)) {
    $sql .= ' AND v.daily_price <= ?';
    $params[] = (float) $maxPriceInput;
}
$sql .= ' ORDER BY v.highlight DESC, v.daily_price ASC';
$vehicleQuery = $db->prepare($sql);
$vehicleQuery->execute($params);
$vehicles = array_map('vehicle_from_row', $vehicleQuery->fetchAll());
if ($user instanceof Wisatawan) {
    $vehicles = $user->cariKendaraan($vehicles, $category !== '' ? $category : null, $maxPriceInput !== '' && is_numeric($maxPriceInput) ? (float) $maxPriceInput : null);
}
$standardsQuery = $db->prepare('SELECT category, daily_price FROM market_standards');
$standardsQuery->execute();
$standards = [];
foreach ($standardsQuery->fetchAll() as $row) {
    $standards[$row['category']] = new StandarHarga($row['category'], (float) $row['daily_price']);
}
$reviewsQuery = $db->prepare('SELECT vehicle_id, ROUND(AVG(rating), 1) AS average_rating, COUNT(*) AS review_count FROM reviews GROUP BY vehicle_id');
$reviewsQuery->execute();
$reviewStats = [];
foreach ($reviewsQuery->fetchAll() as $row) {
    $reviewStats[(int) $row['vehicle_id']] = $row;
}
?>
<section class="mb-7 flex flex-col justify-between gap-5 md:flex-row md:items-end">
    <div>
        <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Katalog kendaraan</p>
        <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Pilih perjalanan Anda</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Harga dibandingkan dengan standar pasar kategori kendaraan. Rental berbadge telah terverifikasi admin.</p>
    </div>
    <form method="get" action="<?= e(app_url()) ?>" class="grid grid-cols-2 gap-2 sm:flex">
        <select name="kategori" aria-label="Kategori" class="rounded-md border border-stone-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua kategori</option>
            <?php foreach ($standards as $name => $standard): ?>
                <option value="<?= e($name) ?>" <?= $category === $name ? 'selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="harga_maks" min="1" step="10000" value="<?= e($maxPriceInput) ?>" placeholder="Maks / hari"
               class="w-36 rounded-md border border-stone-300 px-3 py-2 text-sm">
        <button class="col-span-2 rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold hover:bg-stone-100 sm:col-span-1" type="submit">Terapkan filter</button>
    </form>
</section>

<?php if (!$vehicles): ?>
    <div class="rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-slate-500">Belum ada kendaraan yang cocok dengan filter tersebut.</div>
<?php else: ?>
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($vehicles as $vehicle): ?>
            <?php
            $vehicleId = (int) $vehicle->getId();
            $standard = $standards[$vehicle->getKategori()] ?? null;
            $stats = $reviewStats[$vehicleId] ?? null;
            ?>
            <article class="flex flex-col rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Rental terverifikasi</span>
                            <?php if ($vehicle->isHighlight()): ?><span class="rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900">Pilihan rental</span><?php endif; ?>
                        </div>
                        <h3 class="mt-3 text-lg font-bold text-slate-900"><?= e($vehicle->getNama()) ?></h3>
                        <p class="mt-1 text-sm text-slate-500"><?= e($vehicle->getKategori()) ?> · <?= e($vehicle->getTransmisi()) ?> · <?= e($vehicle->getJumlahKursi()) ?> kursi</p>
                    </div>
                    <span class="whitespace-nowrap rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800">Tersedia</span>
                </div>
                <p class="mt-4 min-h-10 text-sm leading-6 text-slate-600"><?= e($vehicle->getDeskripsi()) ?></p>
                <div class="mt-4 grid grid-cols-2 gap-2 rounded-lg bg-stone-50 p-3 text-xs">
                    <span class="text-slate-500">Bahan bakar</span><span class="text-right font-medium"><?= e($vehicle->getBahanBakar()) ?></span>
                    <span class="text-slate-500">Pemeriksaan fisik</span>
                    <span class="text-right font-medium"><?= $vehicle->isAkiLayak() && $vehicle->isBensinCukup() && $vehicle->isWiperLayak() ? 'Aki · bensin · wiper OK' : 'Perlu pemeriksaan' ?></span>
                </div>
                <div class="mt-4 flex items-end justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold text-slate-900"><?= e(StandarHarga::formatRupiah($vehicle->getHargaSewa())) ?><span class="text-xs font-normal text-slate-500"> / hari</span></p>
                        <?php if ($standard): ?>
                            <p class="mt-1 text-xs <?= $vehicle->getHargaSewa() <= $standard->getHargaPasar() ? 'text-emerald-800' : 'text-slate-500' ?>">
                                Standar <?= e(StandarHarga::formatRupiah($standard->getHargaPasar())) ?> / hari
                            </p>
                        <?php endif; ?>
                    </div>
                    <?php if ($stats): ?><span class="text-sm font-semibold text-amber-700"><?= e($stats['average_rating']) ?> <span class="font-normal text-slate-500">(<?= e($stats['review_count']) ?> ulasan)</span></span><?php endif; ?>
                </div>
                <?php if ($user instanceof Wisatawan): ?>
                    <form method="post" action="<?= e(app_url()) ?>" class="mt-5 grid gap-3 border-t border-stone-100 pt-4" data-booking-form data-price="<?= e($vehicle->getHargaSewa()) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="book">
                        <input type="hidden" name="vehicle_id" value="<?= e($vehicleId) ?>">
                        <div class="grid grid-cols-2 gap-2">
                            <label class="text-xs font-medium text-slate-600">Tanggal mulai
                                <input required type="date" name="start_date" min="<?= e(date('Y-m-d')) ?>" class="mt-1 w-full rounded-md border border-stone-300 px-2 py-2 text-sm">
                            </label>
                            <label class="text-xs font-medium text-slate-600">Tanggal selesai
                                <input required type="date" name="end_date" min="<?= e(date('Y-m-d')) ?>" class="mt-1 w-full rounded-md border border-stone-300 px-2 py-2 text-sm">
                            </label>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="text-xs font-medium text-slate-600">Pembayaran
                                <select name="method" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-2 py-2 text-sm">
                                    <option>QRIS</option><option>Transfer Bank</option><option>E-Wallet</option>
                                </select>
                            </label>
                            <label class="text-xs font-medium text-slate-600">Kode promo
                                <input name="promo_code" placeholder="Contoh: HEMAT10" class="mt-1 w-full rounded-md border border-stone-300 px-2 py-2 text-sm">
                            </label>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="pickup" data-pickup class="rounded border-stone-300 text-emerald-800">
                            Antar-jemput (+Rp 50.000)
                        </label>
                        <p class="text-xs text-slate-500" data-estimate>Perkiraan biaya akan tampil setelah memilih tanggal.</p>
                        <button class="rounded-md bg-emerald-800 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900" type="submit">Pesan kendaraan</button>
                    </form>
                <?php elseif (!$user): ?>
                    <a href="#masuk" class="mt-5 rounded-md border border-emerald-800 px-4 py-2.5 text-center text-sm font-semibold text-emerald-900 hover:bg-emerald-50">Masuk untuk memesan</a>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$reviewsQuery = $db->prepare('SELECT r.*, v.name AS vehicle_name, u.name AS reviewer_name FROM reviews r JOIN vehicles v ON v.id = r.vehicle_id JOIN users u ON u.id = r.user_id ORDER BY r.created_at DESC LIMIT 4');
$reviewsQuery->execute();
$testimonials = $reviewsQuery->fetchAll();
?>
<?php if ($testimonials): ?>
    <section class="mt-12">
        <h2 class="text-xl font-bold text-slate-900">Cerita penyewa</h2>
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <?php foreach ($testimonials as $review): ?>
                <article class="rounded-lg border border-stone-200 bg-white p-4">
                    <p class="text-sm font-semibold text-amber-700"><?= str_repeat('★', (int) $review['rating']) ?><?= str_repeat('☆', 5 - (int) $review['rating']) ?></p>
                    <p class="mt-2 text-sm leading-6 text-slate-700"><?= e($review['comment']) ?></p>
                    <p class="mt-3 text-xs text-slate-500"><?= e($review['reviewer_name']) ?> · <?= e($review['vehicle_name']) ?></p>
                    <?php if ($photoUrl = img_url($review['photo_path'])): ?><img src="<?= e($photoUrl) ?>" alt="Foto testimoni" class="mt-3 max-h-48 rounded-md object-cover"><?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<script>
document.querySelectorAll('[data-booking-form]').forEach((form) => {
    const start = form.querySelector('[name="start_date"]');
    const end = form.querySelector('[name="end_date"]');
    const pickup = form.querySelector('[data-pickup]');
    const output = form.querySelector('[data-estimate]');
    const update = () => {
        if (!start.value || !end.value) {
            output.textContent = 'Perkiraan biaya akan tampil setelah memilih tanggal.';
            return;
        }
        const days = Math.max(1, Math.ceil((new Date(end.value + 'T00:00:00') - new Date(start.value + 'T00:00:00')) / 86400000));
        if (new Date(end.value) < new Date(start.value)) {
            output.textContent = 'Tanggal selesai harus sama atau setelah tanggal mulai.';
            return;
        }
        const total = days * Number(form.dataset.price) + (pickup.checked ? 50000 : 0);
        output.textContent = `${days} hari · perkiraan Rp ${new Intl.NumberFormat('id-ID').format(total)} (sebelum promo)`;
    };
    start.addEventListener('change', () => { end.min = start.value; update(); });
    end.addEventListener('change', update);
    pickup.addEventListener('change', update);
});
</script>
