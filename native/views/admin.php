<?php
/** @var PDO $db */

$providerQuery = $db->prepare("SELECT id, name, email, verification_status FROM users WHERE role = 'penyedia' AND verification_status = 'pending' ORDER BY id");
$providerQuery->execute();
$providers = $providerQuery->fetchAll();
$paymentQuery = $db->prepare("SELECT p.*, b.total_cost, b.start_date, b.end_date, v.name AS vehicle_name, u.name AS customer_name FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN vehicles v ON v.id = b.vehicle_id JOIN users u ON u.id = b.user_id WHERE p.status = 'pending' ORDER BY p.updated_at");
$paymentQuery->execute();
$pendingPayments = $paymentQuery->fetchAll();
$vehicleQuery = $db->prepare("SELECT v.*, u.name AS provider_name FROM vehicles v JOIN users u ON u.id = v.provider_id WHERE u.verification_status = 'verified' AND v.verification_status = 'pending' ORDER BY v.created_at DESC");
$vehicleQuery->execute();
$pendingVehicles = $vehicleQuery->fetchAll();
?>
<div class="mb-6">
    <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Panel admin sistem</p>
    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Verifikasi & pembayaran</h1>
</div>
<section class="mb-9">
    <h2 class="mb-3 text-lg font-bold text-slate-900">Rental menunggu verifikasi</h2>
    <?php if (!$providers): ?>
        <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Tidak ada rental yang menunggu verifikasi.</p>
    <?php else: ?>
        <div class="space-y-2">
            <?php foreach ($providers as $provider): ?>
                <article class="flex flex-col justify-between gap-3 rounded-lg border border-stone-200 bg-white p-4 sm:flex-row sm:items-center">
                    <div><p class="font-semibold text-slate-900"><?= e($provider['name']) ?></p><p class="text-sm text-slate-500"><?= e($provider['email']) ?></p></div>
                    <form method="post" action="<?= e(app_url()) ?>">
                        <?= csrf_field() ?><input type="hidden" name="action" value="verify_provider"><input type="hidden" name="provider_id" value="<?= e($provider['id']) ?>">
                        <button class="rounded-md border border-emerald-800 px-3 py-2 text-sm font-semibold text-emerald-900 hover:bg-emerald-50" type="submit">Verifikasi rental</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<section class="mb-9">
    <h2 class="mb-3 text-lg font-bold text-slate-900">Konfirmasi pembayaran</h2>
    <?php if (!$pendingPayments): ?>
        <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Tidak ada pembayaran yang menunggu.</p>
    <?php else: ?>
        <div class="space-y-3">
            <?php foreach ($pendingPayments as $payment): ?>
                <article class="flex flex-col justify-between gap-4 rounded-lg border border-stone-200 bg-white p-4 sm:flex-row sm:items-center">
                    <div>
                        <p class="font-semibold text-slate-900"><?= e($payment['vehicle_name']) ?> · <?= e($payment['customer_name']) ?></p>
                        <p class="mt-1 text-sm text-slate-600"><?= e($payment['method']) ?> · <?= e(StandarHarga::formatRupiah((float) $payment['total_cost'])) ?></p>
                        <p class="mt-1 text-xs text-slate-500"><?= e($payment['start_date']) ?> – <?= e($payment['end_date']) ?></p>
                        <?php if ($proofUrl = img_url($payment['proof_path'])): ?><a href="<?= e($proofUrl) ?>" target="_blank" rel="noopener" class="mt-2 inline-block text-sm font-semibold text-emerald-800 underline">Buka bukti pembayaran</a><?php else: ?><span class="mt-2 inline-block text-xs text-amber-800">Belum ada bukti bayar</span><?php endif; ?>
                    </div>
                    <?php if ($payment['proof_path']): ?>
                        <form method="post" action="<?= e(app_url()) ?>">
                            <?= csrf_field() ?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="booking_id" value="<?= e($payment['booking_id']) ?>">
                            <button class="rounded-md bg-emerald-800 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-900" type="submit">Verifikasi lunas</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
<section>
    <h2 class="mb-3 text-lg font-bold text-slate-900">Kendaraan terdaftar</h2>
    <?php if (!$pendingVehicles): ?>
        <p class="rounded-lg border border-stone-200 bg-white p-4 text-sm text-slate-500">Tidak ada kendaraan yang menunggu verifikasi.</p>
    <?php else: ?>
        <div class="overflow-x-auto rounded-lg border border-stone-200 bg-white">
            <table class="w-full min-w-[38rem] text-left text-sm">
                <thead class="bg-stone-100 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Kendaraan</th><th class="px-4 py-3">Penyedia</th><th class="px-4 py-3">Harga / hari</th><th class="px-4 py-3">Highlight</th><th class="px-4 py-3">Tindakan</th></tr></thead>
                <tbody class="divide-y divide-stone-100"><?php foreach ($pendingVehicles as $vehicle): ?>
                    <tr><td class="px-4 py-3 font-semibold"><?= e($vehicle['name']) ?><span class="block text-xs font-normal text-slate-500"><?= e($vehicle['category']) ?></span></td><td class="px-4 py-3"><?= e($vehicle['provider_name']) ?></td><td class="px-4 py-3"><?= e(StandarHarga::formatRupiah((float) $vehicle['daily_price'])) ?></td><td class="px-4 py-3"><?= $vehicle['highlight'] ? 'Ya' : 'Tidak' ?></td><td class="px-4 py-3"><form method="post" action="<?= e(app_url()) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="verify_vehicle"><input type="hidden" name="vehicle_id" value="<?= e($vehicle['id']) ?>"><button class="rounded-md border border-emerald-800 px-3 py-1.5 text-xs font-semibold text-emerald-900 hover:bg-emerald-50" type="submit">Verifikasi</button></form></td></tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
