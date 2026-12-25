<?php
/** @var PDO $db */
/** @var Wisatawan $user */

$statement = $db->prepare('SELECT b.*, v.name AS vehicle_name, v.category, p.method, p.status AS payment_status, p.proof_path, r.id AS review_id FROM bookings b JOIN vehicles v ON v.id = b.vehicle_id JOIN payments p ON p.booking_id = b.id LEFT JOIN reviews r ON r.booking_id = b.id WHERE b.user_id = ? ORDER BY b.created_at DESC');
$statement->execute([$user->getIdPengguna()]);
$bookings = $statement->fetchAll();
?>
<div class="mb-6">
    <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Akun wisatawan</p>
    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Pesanan saya</h1>
    <p class="mt-2 text-sm text-slate-600">Unggah bukti pembayaran untuk konfirmasi, lalu bagikan ulasan setelah perjalanan selesai.</p>
</div>
<?php if (!$bookings): ?>
    <div class="rounded-xl border border-stone-200 bg-white p-8 text-center">
        <p class="font-semibold text-slate-800">Belum ada pemesanan.</p>
        <a href="<?= e(app_url()) ?>" class="mt-3 inline-block text-sm font-semibold text-emerald-800">Lihat katalog kendaraan</a>
    </div>
<?php else: ?>
    <div class="space-y-4">
        <?php foreach ($bookings as $booking): ?>
            <article class="grid gap-5 rounded-xl border border-stone-200 bg-white p-5 lg:grid-cols-[1fr_19rem]">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900"><?= e($booking['vehicle_name']) ?></h2>
                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700"><?= e($booking['status'] === 'completed' ? 'Selesai' : ucfirst($booking['status'])) ?></span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-medium <?= $booking['payment_status'] === 'paid' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-900' ?>"><?= e($booking['payment_status'] === 'paid' ? 'Lunas' : 'Menunggu pembayaran') ?></span>
                    </div>
                    <p class="mt-2 text-sm text-slate-600"><?= e($booking['start_date']) ?> – <?= e($booking['end_date']) ?> · <?= e($booking['duration_days']) ?> hari · <?= e($booking['category']) ?></p>
                    <p class="mt-1 text-sm text-slate-600">Pembayaran: <?= e($booking['method']) ?><?= (bool) $booking['pickup_required'] ? ' · Antar-jemput' : '' ?><?= $booking['promo_code'] ? ' · Promo ' . e($booking['promo_code']) : '' ?></p>
                    <p class="mt-3 text-lg font-bold text-slate-900"><?= e(StandarHarga::formatRupiah((float) $booking['total_cost'])) ?></p>
                    <?php if ($booking['proof_path']): ?>
                        <?php if ($proofUrl = img_url($booking['proof_path'])): ?><a class="mt-3 inline-block text-sm font-semibold text-emerald-800 underline" href="<?= e($proofUrl) ?>" target="_blank" rel="noopener">Lihat bukti pembayaran</a><?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="border-t border-stone-100 pt-4 lg:border-l lg:border-t-0 lg:pl-5 lg:pt-0">
                    <?php if ($booking['payment_status'] === 'pending' && !$booking['proof_path']): ?>
                        <form method="post" enctype="multipart/form-data" action="<?= e(app_url()) ?>" class="space-y-3">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="payment">
                            <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                            <label class="block text-sm font-semibold text-slate-700">Unggah bukti bayar
                                <input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp" required class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-xs file:font-semibold">
                            </label>
                            <p class="text-xs text-slate-500">JPG, PNG, atau WEBP · Maksimal 5 MB.</p>
                            <button class="w-full rounded-md bg-emerald-800 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-900" type="submit">Kirim bukti</button>
                        </form>
                    <?php elseif ($booking['payment_status'] === 'pending'): ?>
                        <p class="rounded-md bg-amber-50 p-3 text-sm leading-5 text-amber-900">Bukti pembayaran diterima. Menunggu verifikasi admin.</p>
                    <?php endif; ?>
                    <?php if ($booking['status'] === 'completed' && $booking['payment_status'] === 'paid' && !$booking['review_id']): ?>
                        <form method="post" enctype="multipart/form-data" action="<?= e(app_url()) ?>" class="space-y-3 <?= $booking['payment_status'] === 'pending' ? 'mt-4' : '' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="review">
                            <input type="hidden" name="booking_id" value="<?= e($booking['id']) ?>">
                            <label class="block text-sm font-semibold text-slate-700">Beri rating
                                <select name="rating" required class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm">
                                    <option value="">Pilih rating</option>
                                    <option value="5">5 — Sangat baik</option><option value="4">4 — Baik</option>
                                    <option value="3">3 — Cukup</option><option value="2">2 — Kurang</option><option value="1">1 — Buruk</option>
                                </select>
                            </label>
                            <label class="block text-sm font-semibold text-slate-700">Komentar
                                <textarea name="comment" rows="3" maxlength="1000" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2 text-sm" placeholder="Ceritakan pengalaman Anda"></textarea>
                            </label>
                            <label class="block text-xs font-medium text-slate-600">Foto testimoni (opsional)
                                <input type="file" name="photo" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full text-xs">
                            </label>
                            <button class="w-full rounded-md border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-50" type="submit">Kirim ulasan</button>
                        </form>
                    <?php elseif ($booking['review_id']): ?>
                        <p class="text-sm font-medium text-emerald-800">Ulasan Anda sudah diterbitkan.</p>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
