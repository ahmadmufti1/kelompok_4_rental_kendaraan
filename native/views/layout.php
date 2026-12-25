<?php
/** @var Pengguna|null $user */
/** @var string|null $error */
/** @var string|null $flash */
/** @var string $content */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Rental kendaraan terverifikasi dengan harga transparan dan pemesanan mudah.">
    <title>SewaKita — Rental kendaraan terpercaya</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        input, select, textarea { color-scheme: light; }
    </style>
</head>
<body class="min-h-screen bg-stone-50 text-slate-800">
<header class="border-b border-stone-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
        <a href="<?= e(app_url()) ?>" class="text-xl font-bold tracking-tight text-slate-900">Sewa<span class="text-emerald-700">Kita</span></a>
        <nav class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-medium">
            <?php if ($user): ?>
                <?php foreach ($user->tampilkanMenu() as $label => $target): ?>
                    <a class="text-slate-600 hover:text-emerald-800" href="<?= e(NATIVE_BASE_URL . '/' . ltrim($target, '/')) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <span class="hidden text-slate-300 sm:inline">|</span>
                <span class="text-slate-500"><?= e($user->getNama()) ?></span>
                <form method="post" action="<?= e(app_url()) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="logout">
                    <button class="text-slate-600 hover:text-red-700" type="submit">Keluar</button>
                </form>
            <?php else: ?>
                <a class="text-slate-600 hover:text-emerald-800" href="#masuk">Masuk</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10">
    <?php if ($error): ?>
        <div role="alert" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= e($error) ?></div>
    <?php endif; ?>
    <?php if ($flash): ?>
        <div role="status" class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"><?= e($flash) ?></div>
    <?php endif; ?>

    <?php if (!$user): ?>
        <section id="masuk" class="mb-8 grid gap-6 rounded-xl border border-stone-200 bg-white p-5 md:grid-cols-[1fr_auto] md:items-center md:p-7">
            <div>
                <p class="text-sm font-semibold uppercase tracking-wide text-emerald-800">Rental lebih tenang</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900">Kendaraan terpilih, harga transparan.</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Bandingkan harga harian, cek kondisi kendaraan, lalu pesan rental terverifikasi langsung dari katalog.</p>
            </div>
            <form method="post" action="<?= e(app_url()) ?>" class="grid gap-3 sm:grid-cols-2 md:w-[26rem]">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">
                <label class="sr-only" for="login-email">Email</label>
                <input id="login-email" name="email" type="email" required autocomplete="username" placeholder="Email akun"
                       class="rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none">
                <label class="sr-only" for="login-password">Password</label>
                <input id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="Password"
                       class="rounded-md border border-stone-300 px-3 py-2 text-sm focus:border-emerald-700 focus:outline-none">
                <button class="rounded-md bg-emerald-800 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-900 sm:col-span-2" type="submit">Masuk ke akun</button>
            </form>
        </section>
    <?php endif; ?>

    <?= $content ?>
</main>
<footer class="mt-12 border-t border-stone-200 bg-white">
    <div class="mx-auto flex max-w-7xl flex-col gap-1 px-4 py-6 text-xs text-slate-500 sm:px-6 md:flex-row md:justify-between">
        <span>SewaKita · Rental kendaraan tanpa biaya tersembunyi.</span>
        <span>Mobil dan motor saja — tidak termasuk hotel, tiket wisata, atau pemandu wisata.</span>
    </div>
</footer>
</body>
</html>
