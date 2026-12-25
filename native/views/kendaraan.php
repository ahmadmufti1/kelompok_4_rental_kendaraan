<?php
/** @var PDO $db */

$categoryQuery = $db->prepare('SELECT category FROM market_standards ORDER BY category');
$categoryQuery->execute();
$categories = $categoryQuery->fetchAll(PDO::FETCH_COLUMN);
?>
<div class="mb-6">
    <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Panel penyedia jasa</p>
    <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Daftarkan kendaraan</h1>
    <p class="mt-2 text-sm text-slate-600">Kendaraan baru akan ditinjau admin sebelum muncul di katalog publik.</p>
</div>
<form method="post" action="<?= e(app_url()) ?>" class="max-w-3xl rounded-xl border border-stone-200 bg-white p-5 sm:p-7">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_vehicle">
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="text-sm font-medium text-slate-700">Nama kendaraan
            <input name="name" maxlength="100" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2">
        </label>
        <label class="text-sm font-medium text-slate-700">Kategori
            <select name="category" required class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2">
                <option value="">Pilih kategori</option><?php foreach ($categories as $category): ?><option><?= e($category) ?></option><?php endforeach; ?>
            </select>
        </label>
        <label class="text-sm font-medium text-slate-700">Harga sewa per hari (Rp)
            <input name="daily_price" type="number" min="1" step="1000" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2">
        </label>
        <label class="text-sm font-medium text-slate-700">Transmisi
            <select name="transmission" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2"><option>Automatic</option><option>Manual</option></select>
        </label>
        <label class="text-sm font-medium text-slate-700">Jumlah kursi
            <input name="seats" type="number" min="1" max="20" value="5" required class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2">
        </label>
        <label class="text-sm font-medium text-slate-700">Bahan bakar
            <select name="fuel" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2"><option>Bensin</option><option>Diesel</option><option>Hybrid</option><option>Listrik</option></select>
        </label>
        <label class="text-sm text-slate-700 sm:col-span-2">Deskripsi
            <textarea name="description" maxlength="500" rows="3" class="mt-1 w-full rounded-md border border-stone-300 px-3 py-2" placeholder="Jelaskan kondisi dan fasilitas kendaraan"></textarea>
        </label>
    </div>
    <fieldset class="mt-5">
        <legend class="text-sm font-semibold text-slate-800">Pemeriksaan kelayakan fisik kendaraan</legend>
        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="battery_ok" checked> Aki layak</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="fuel_ok" checked> Bensin cukup</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="wiper_ok" checked> Wiper layak</label>
        </div>
    </fieldset>
    <label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="highlight"> Ajukan sebagai highlight di katalog</label>
    <button class="mt-6 rounded-md bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900" type="submit">Simpan kendaraan</button>
</form>
