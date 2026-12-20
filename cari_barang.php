<?php
include 'koneksi.php';
include 'mahasiswa_nav.php';

$q_keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
$q_lokasi  = isset($_GET['lokasi']) ? trim($_GET['lokasi']) : '';

$where = ["b.jenis_laporan = 'temuan'", "b.status = 'tersedia'"];
if ($q_keyword !== '') {
    $safe_q = mysqli_real_escape_string($conn, $q_keyword);
    $where[] = "(b.nama_barang LIKE '%$safe_q%' OR b.ciri_ciri LIKE '%$safe_q%')";
}
if ($q_lokasi !== '') {
    $safe_l = mysqli_real_escape_string($conn, $q_lokasi);
    $where[] = "b.lokasi LIKE '%$safe_l%'";
}

$sql = "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id = u.id WHERE " . implode(' AND ', $where) . " ORDER BY b.id DESC";
$res = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Barang Ditemukan - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-6xl mx-auto space-y-6">
        <?php render_mahasiswa_header($current_page, $nama_display); ?>

        <!-- FORM PENCARIAN & FILTER BARANG DITEMUKAN (UC-05) -->
        <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Cari Barang Ditemukan</h2>
                    <p class="text-xs text-slate-500">Gunakan kata kunci atau lokasi untuk menyaring barang ditemukan yang telah diverifikasi Admin.</p>
                </div>
                <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-lg w-fit">
                    Ditemukan <?= mysqli_num_rows($res); ?> Barang Tersedia
                </span>
            </div>

            <form action="cari_barang.php" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 text-sm">
                <div class="md:col-span-5">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Kata Kunci Nama / Ciri Barang</label>
                    <input type="text" name="q" value="<?= htmlspecialchars($q_keyword); ?>" placeholder="Contoh: Charger, Dompet, Kunci Motor..." class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-bold text-slate-600 mb-1">Filter Lokasi Penemuan</label>
                    <input type="text" name="lokasi" value="<?= htmlspecialchars($q_lokasi); ?>" placeholder="Contoh: Gedung U, Kantin, Perpustakaan..." class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div class="md:col-span-3 flex items-end gap-2">
                    <button type="submit" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-2.5 px-4 rounded-xl shadow-sm transition cursor-pointer">🔍 Cari</button>
                    <?php if ($q_keyword !== '' || $q_lokasi !== ''): ?>
                    <a href="cari_barang.php" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold py-2.5 px-4 rounded-xl transition">Reset</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <!-- HASIL PENCARIAN BARANG DITEMUKAN -->
        <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
            <?php if ($res && mysqli_num_rows($res) > 0): ?>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php while ($item = mysqli_fetch_assoc($res)):
                    $foto_url = !empty($item['foto']) ? htmlspecialchars($item['foto']) : 'https://placehold.co/400x300?text=No+Foto';
                ?>
                <article class="rounded-2xl border border-slate-200/80 overflow-hidden bg-white shadow-xs hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="h-44 bg-slate-100 overflow-hidden">
                            <img src="<?= $foto_url; ?>" alt="<?= htmlspecialchars($item['nama_barang']); ?>" class="w-full h-full object-cover">
                        </div>
                        <div class="p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-base text-slate-900 leading-snug"><?= htmlspecialchars($item['nama_barang']); ?></h3>
                                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded uppercase shrink-0">Tersedia</span>
                            </div>
                            <p class="text-xs text-indigo-600 font-semibold">📍 <?= htmlspecialchars($item['lokasi']); ?></p>
                            <p class="text-[11px] text-slate-400">📅 Ditemukan: <?= date('d M Y', strtotime($item['tanggal'])); ?></p>
                            <p class="text-xs text-slate-600 line-clamp-2 bg-slate-50 p-2.5 rounded-xl border border-slate-100"><?= htmlspecialchars($item['ciri_ciri']); ?></p>
                        </div>
                    </div>
                    <div class="px-4 pb-4 pt-1 flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-400">Pelapor: <?= htmlspecialchars($item['nama_lengkap']); ?></span>
                        <a href="klaim_barang.php?id=<?= intval($item['id']); ?>" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-3.5 py-2 rounded-xl transition shadow-xs">Lihat &amp; Ajukan Klaim &rarr;</a>
                    </div>
                </article>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="text-center py-12 space-y-2">
                <p class="text-slate-500 font-semibold text-sm">Tidak ditemukan barang yang sesuai dengan filter pencarian Anda.</p>
                <p class="text-xs text-slate-400">Anda dapat mencoba kata kunci lain atau membuat laporan kehilangan pada menu <b>Laporkan Kehilangan</b>.</p>
            </div>
            <?php endif; ?>
        </section>
    </div>
</body>
</html>
