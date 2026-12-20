<?php
include 'koneksi.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// --- BAGIAN LOGIKA AKSI ADMIN ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $act = $_GET['action'];

    $anchor = '#bagian-1';

    // UC-08: Setujui Laporan Barang Ditemukan
    if ($act == 'setuju') {
        mysqli_query($conn, "UPDATE barang SET status='tersedia' WHERE id='$id' AND jenis_laporan='temuan'");
        $_SESSION['notif'] = "Laporan barang ditemukan disetujui dan dipublikasikan ke halaman pencarian.";
        $_SESSION['notif_type'] = "success";
        $anchor = '#bagian-1';
    }
    // UC-09: Setujui Laporan Kehilangan Barang
    elseif ($act == 'setuju_hilang') {
        mysqli_query($conn, "UPDATE barang SET status='tersedia' WHERE id='$id' AND jenis_laporan='hilang'");
        $_SESSION['notif'] = "Laporan kehilangan barang dari Mahasiswa telah disetujui.";
        $_SESSION['notif_type'] = "success";
        $anchor = '#bagian-2';
    }
    // UC-10: Validasi & Selesaikan Pengajuan Klaim
    elseif ($act == 'validasi_klaim') {
        $now = date('Y-m-d H:i:s');
        mysqli_query($conn, "UPDATE barang SET status='selesai', tanggal_kembali='$now' WHERE id='$id'");
        $_SESSION['notif'] = "Validasi klaim disetujui! Barang telah diserahkan dan kasus ditandai selesai.";
        $_SESSION['notif_type'] = "success";
        $anchor = '#bagian-3';
    }
    // UC-10: Tolak Klaim (Kembalikan ke daftar pencarian tersedia)
    elseif ($act == 'tolak_klaim') {
        mysqli_query($conn, "UPDATE barang SET status='tersedia' WHERE id='$id'");
        $_SESSION['notif'] = "Pengajuan klaim ditolak. Barang dikembalikan ke status tersedia.";
        $_SESSION['notif_type'] = "error";
        $anchor = '#bagian-3';
    }
    // Tandai Selesai Manual
    elseif ($act == 'selesai') {
        $now = date('Y-m-d H:i:s');
        mysqli_query($conn, "UPDATE barang SET status='selesai', tanggal_kembali='$now' WHERE id='$id'");
        $_SESSION['notif'] = "Kasus berhasil ditandai selesai dan dipindahkan ke riwayat pengembalian.";
        $_SESSION['notif_type'] = "success";
        $anchor = isset($_GET['from']) ? '#' . preg_replace('/[^a-z0-9-]/', '', $_GET['from']) : '#bagian-4';
    }
    // UC-11: Hapus Data Riwayat
    elseif ($act == 'hapus') {
        mysqli_query($conn, "DELETE FROM barang WHERE id='$id'");
        $_SESSION['notif'] = "Data laporan berhasil dihapus dari riwayat.";
        $_SESSION['notif_type'] = "success";
        $anchor = '#bagian-5';
    }

    header("Location: admin_verifikasi.php" . $anchor);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Kontrol Admin - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>
        body { background-color: #f8fafc; }
        dialog::backdrop { background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); }
    </style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">

    <dialog id="modalDetail" class="m-auto rounded-2xl shadow-2xl border-0 p-0 w-11/12 max-w-md bg-white overflow-hidden">
        <div class="bg-indigo-600 px-6 py-4 flex justify-between items-center">
            <h3 class="font-bold text-white text-lg">Detail Lengkap Laporan</h3>
            <button onclick="document.getElementById('modalDetail').close()" class="text-indigo-200 hover:text-white font-bold text-xl">&times;</button>
        </div>
        <div class="p-6 space-y-4 text-sm text-slate-700">
            <div><span class="block text-xs font-bold text-slate-400 uppercase">Tanggal Kejadian</span><p id="mdl_tanggal" class="font-medium">-</p></div>
            <div><span class="block text-xs font-bold text-slate-400 uppercase">Lokasi</span><p id="mdl_lokasi" class="font-medium">-</p></div>
            <div><span class="block text-xs font-bold text-slate-400 uppercase">Ciri-Ciri Spesifik</span><p id="mdl_ciri" class="bg-slate-50 p-3 rounded-lg border border-slate-100 mt-1 whitespace-pre-wrap">-</p></div>
        </div>
        <div class="bg-slate-50 px-6 py-4 flex justify-end border-t border-slate-100">
            <button onclick="document.getElementById('modalDetail').close()" class="bg-slate-200 hover:bg-slate-300 text-slate-700 px-4 py-2 rounded-lg font-bold text-sm transition">Tutup Detail</button>
        </div>
    </dialog>

    <div class="max-w-6xl mx-auto space-y-6">

        <header class="bg-white p-6 rounded-2xl flex flex-col sm:flex-row justify-between sm:items-center gap-4 shadow-sm border border-slate-200">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-indigo-600">PANEL KONTROL ADMINISTRATOR</span>
                <h1 class="text-2xl font-bold text-slate-800 mt-1">Sistem Informasi Barang Hilang &amp; Ditemukan</h1>
                <p class="text-sm text-slate-500 mt-1">Pengguna: <span class="font-medium text-slate-700"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Administrator Utama'); ?></span> | Hak Akses: <span class="text-[10px] font-bold text-slate-700 bg-slate-200 px-2 py-0.5 rounded uppercase">ADMIN</span></p>
            </div>
            <a href="logout.php" class="bg-[#ff0033] hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm shadow-md transition w-fit">Keluar (Logout)</a>
        </header>

        <?php if (isset($_SESSION['notif'])):
            $is_err = (isset($_SESSION['notif_type']) && $_SESSION['notif_type'] === 'error');
        ?>
        <div id="notifBanner" class="fixed top-5 left-1/2 -translate-x-1/2 z-50 w-[calc(100%-2rem)] max-w-md <?= $is_err ? 'bg-red-50 border-red-300 text-red-800' : 'bg-emerald-50 border-emerald-300 text-emerald-800'; ?> border px-5 py-3.5 rounded-2xl flex items-center justify-between gap-4 shadow-xl transition-opacity duration-500">
            <div class="flex items-center gap-3 text-sm font-medium">
                <span><?= $is_err ? '⚠️' : '✅'; ?></span>
                <span><?= htmlspecialchars($_SESSION['notif']); ?></span>
            </div>
            <button type="button" onclick="document.getElementById('notifBanner').remove()" class="text-lg font-bold opacity-60 hover:opacity-100 leading-none">&times;</button>
        </div>
        <?php unset($_SESSION['notif'], $_SESSION['notif_type']); endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-slate-200 space-y-8">
            <h2 class="text-lg font-bold text-slate-800">Panel Validasi &amp; Verifikasi Administrator</h2>

            <!-- 1. UC-08 VERIFIKASI LAPORAN BARANG DITEMUKAN -->
            <div id="bagian-1" class="space-y-4 scroll-mt-6">
                <h3 class="text-[12px] font-bold text-emerald-700 uppercase bg-emerald-50 px-3 py-2 rounded-lg w-fit tracking-wide border border-emerald-100">1. VERIFIKASI LAPORAN BARANG DITEMUKAN (Butuh Persetujuan)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                                <th class="px-4 py-3 font-semibold rounded-tl-lg w-20">Foto</th>
                                <th class="px-4 py-3 font-semibold">Nama Barang</th>
                                <th class="px-4 py-3 font-semibold">Pelapor (Mahasiswa)</th>
                                <th class="px-4 py-3 font-semibold rounded-tr-lg w-64 text-center">Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id=u.id WHERE b.jenis_laporan='temuan' AND b.status='menunggu' ORDER BY b.id DESC");
                            if ($q && mysqli_num_rows($q) > 0):
                                while ($adm = mysqli_fetch_assoc($q)):
                            ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($adm['foto'])): ?>
                                        <a href="<?= htmlspecialchars($adm['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($adm['foto']); ?>" class="w-10 h-10 object-cover rounded-lg border border-slate-200 hover:opacity-75"></a>
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($adm['nama_barang']); ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($adm['nama_lengkap']); ?></td>
                                <td class="px-4 py-3 flex gap-2 justify-center">
                                    <button type="button" onclick="bukaDetail('<?= date('d M Y', strtotime($adm['tanggal'])); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $adm['lokasi']), ENT_QUOTES); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $adm['ciri_ciri']), ENT_QUOTES); ?>')" class="bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg font-bold text-xs transition">🔍 Detail</button>
                                    <a href="admin_verifikasi.php?action=setuju&id=<?= intval($adm['id']); ?>" onclick="return confirmLink(event, 'Setujui laporan barang ditemukan ini untuk dipublikasikan?')" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition">✅ Setujui Publikasi</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="4" class="py-8 text-center text-slate-400 text-sm">Tidak ada laporan barang ditemukan baru yang menunggu verifikasi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. UC-09 VERIFIKASI LAPORAN KEHILANGAN BARANG -->
            <div id="bagian-2" class="space-y-4 pt-4 border-t border-slate-100 scroll-mt-6">
                <h3 class="text-[12px] font-bold text-rose-700 uppercase bg-rose-50 px-3 py-2 rounded-lg w-fit tracking-wide border border-rose-100">2. VERIFIKASI LAPORAN KEHILANGAN BARANG (Dari Mahasiswa)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                                <th class="px-4 py-3 font-semibold rounded-tl-lg w-20">Foto</th>
                                <th class="px-4 py-3 font-semibold">Nama Barang</th>
                                <th class="px-4 py-3 font-semibold">Pelapor (Mahasiswa)</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold rounded-tr-lg w-64 text-center">Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q2 = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id=u.id WHERE b.jenis_laporan='hilang' AND b.status != 'selesai' ORDER BY b.id DESC");
                            if ($q2 && mysqli_num_rows($q2) > 0):
                                while ($los = mysqli_fetch_assoc($q2)):
                            ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($los['foto'])): ?>
                                        <a href="<?= htmlspecialchars($los['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($los['foto']); ?>" class="w-10 h-10 object-cover rounded-lg border border-slate-200 hover:opacity-75"></a>
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($los['nama_barang']); ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($los['nama_lengkap']); ?></td>
                                <td class="px-4 py-3">
                                    <?php if ($los['status'] == 'menunggu'): ?>
                                        <span class="text-amber-700 bg-amber-50 px-2 py-1 border border-amber-200 rounded text-xs font-bold">Menunggu Persetujuan</span>
                                    <?php else: ?>
                                        <span class="text-rose-600 bg-rose-50 px-2 py-1 border border-rose-100 rounded text-xs font-bold">Disetujui (Aktif Mencari)</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 flex gap-2 justify-center items-center h-full">
                                    <button type="button" onclick="bukaDetail('<?= date('d M Y', strtotime($los['tanggal'])); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $los['lokasi']), ENT_QUOTES); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $los['ciri_ciri']), ENT_QUOTES); ?>')" class="bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg font-bold text-xs transition mt-1.5">🔍 Detail</button>
                                    <?php if ($los['status'] == 'menunggu'): ?>
                                        <a href="admin_verifikasi.php?action=setuju_hilang&id=<?= intval($los['id']); ?>" onclick="return confirmLink(event, 'Setujui laporan kehilangan dari mahasiswa ini?')" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition mt-1.5">✅ Setujui Laporan</a>
                                    <?php else: ?>
                                        <a href="admin_verifikasi.php?action=selesai&from=bagian-2&id=<?= intval($los['id']); ?>" onclick="return confirmLink(event, 'Apakah Anda yakin barang ini sudah ditemukan dan diserahkan ke mahasiswa bersangkutan?')" class="bg-indigo-500 hover:bg-indigo-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition mt-1.5">🏁 Tandai Selesai</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-400 text-sm">Belum ada laporan kehilangan yang aktif.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. UC-10 VALIDASI KLAIM & SERAH TERIMA BARANG -->
            <div id="bagian-3" class="space-y-4 pt-4 border-t border-slate-100 scroll-mt-6">
                <h3 class="text-[12px] font-bold text-blue-700 uppercase bg-blue-50 px-3 py-2 rounded-lg w-fit tracking-wide border border-blue-100">3. VALIDASI PENGAJUAN KLAIM &amp; SERAH TERIMA BARANG</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                                <th class="px-4 py-3 font-semibold rounded-tl-lg w-20">Foto</th>
                                <th class="px-4 py-3 font-semibold">Nama Barang</th>
                                <th class="px-4 py-3 font-semibold">Pelapor Barang (Mahasiswa)</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold rounded-tr-lg w-72 text-center">Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q_klaim = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id=u.id WHERE b.jenis_laporan='temuan' AND b.status = 'diklaim' ORDER BY b.id DESC");
                            if ($q_klaim && mysqli_num_rows($q_klaim) > 0):
                                while ($klm = mysqli_fetch_assoc($q_klaim)):
                            ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($klm['foto'])): ?>
                                        <a href="<?= htmlspecialchars($klm['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($klm['foto']); ?>" class="w-10 h-10 object-cover rounded-lg border border-slate-200 hover:opacity-75"></a>
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($klm['nama_barang']); ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($klm['nama_lengkap']); ?></td>
                                <td class="px-4 py-3"><span class="text-blue-700 bg-blue-50 px-2 py-1 border border-blue-200 rounded text-xs font-bold">Menunggu Validasi Klaim</span></td>
                                <td class="px-4 py-3 flex gap-2 justify-center items-center h-full">
                                    <button type="button" onclick="bukaDetail('<?= date('d M Y', strtotime($klm['tanggal'])); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $klm['lokasi']), ENT_QUOTES); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $klm['ciri_ciri']), ENT_QUOTES); ?>')" class="bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg font-bold text-xs transition mt-1.5">🔍 Detail</button>
                                    <a href="admin_verifikasi.php?action=validasi_klaim&id=<?= intval($klm['id']); ?>" onclick="return confirmLink(event, 'Validasi klaim ini dan tandai barang telah diserahkan ke pemiliknya?')" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition mt-1.5">✅ Validasi &amp; Selesaikan</a>
                                    <a href="admin_verifikasi.php?action=tolak_klaim&id=<?= intval($klm['id']); ?>" onclick="return confirmLink(event, 'Tolak klaim ini dan kembalikan barang ke daftar pencarian tersedia?')" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition mt-1.5">❌ Tolak</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-400 text-sm">Belum ada pengajuan klaim barang yang menunggu validasi.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. LAPORAN BARANG DITEMUKAN AKTIF -->
            <div id="bagian-4" class="space-y-4 pt-4 border-t border-slate-100 scroll-mt-6">
                <h3 class="text-[12px] font-bold text-indigo-700 uppercase bg-indigo-50 px-3 py-2 rounded-lg w-fit tracking-wide border border-indigo-100">4. DAFTAR BARANG DITEMUKAN AKTIF (Tersedia di Pencarian)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                                <th class="px-4 py-3 font-semibold rounded-tl-lg w-20">Foto</th>
                                <th class="px-4 py-3 font-semibold">Nama Barang</th>
                                <th class="px-4 py-3 font-semibold">Pelapor (Mahasiswa)</th>
                                <th class="px-4 py-3 font-semibold">Status</th>
                                <th class="px-4 py-3 font-semibold rounded-tr-lg w-64 text-center">Tindakan Admin</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q4 = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id=u.id WHERE b.jenis_laporan='temuan' AND b.status = 'tersedia' ORDER BY b.id DESC");
                            if ($q4 && mysqli_num_rows($q4) > 0):
                                while ($tmn = mysqli_fetch_assoc($q4)):
                            ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($tmn['foto'])): ?>
                                        <a href="<?= htmlspecialchars($tmn['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($tmn['foto']); ?>" class="w-10 h-10 object-cover rounded-lg border border-slate-200 hover:opacity-75"></a>
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-700"><?= htmlspecialchars($tmn['nama_barang']); ?></td>
                                <td class="px-4 py-3 text-slate-600"><?= htmlspecialchars($tmn['nama_lengkap']); ?></td>
                                <td class="px-4 py-3"><span class="text-emerald-600 bg-emerald-50 px-2 py-1 border border-emerald-100 rounded text-xs font-bold">Tersedia</span></td>
                                <td class="px-4 py-3 flex gap-2 justify-center items-center h-full">
                                    <button type="button" onclick="bukaDetail('<?= date('d M Y', strtotime($tmn['tanggal'])); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $tmn['lokasi']), ENT_QUOTES); ?>', '<?= htmlspecialchars(str_replace(["\r", "\n"], ' ', $tmn['ciri_ciri']), ENT_QUOTES); ?>')" class="bg-slate-100 hover:bg-slate-200 text-slate-600 border border-slate-200 px-3 py-1.5 rounded-lg font-bold text-xs transition mt-1.5">🔍 Detail</button>
                                    <a href="admin_verifikasi.php?action=selesai&id=<?= intval($tmn['id']); ?>" onclick="return confirmLink(event, 'Apakah Anda yakin barang ditemukan ini sudah diklaim/diserahkan secara langsung di Kantor Admin?')" class="bg-indigo-500 hover:bg-indigo-600 text-white px-3 py-1.5 rounded-lg font-bold text-xs shadow-sm transition mt-1.5">🏁 Tandai Selesai</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-400 text-sm">Belum ada barang ditemukan aktif di daftar pencarian.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5. UC-11 KELOLA RIWAYAT PENGEMBALIAN BARANG -->
            <div id="bagian-5" class="space-y-4 pt-4 border-t border-slate-100 scroll-mt-6">
                <h3 class="text-[12px] font-bold text-slate-700 uppercase bg-slate-100 px-3 py-2 rounded-lg w-fit tracking-wide border border-slate-200">5. RIWAYAT PENGEMBALIAN BARANG (Kasus Selesai)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap">
                        <thead>
                            <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                                <th class="px-4 py-3 font-semibold rounded-tl-lg w-20">Foto</th>
                                <th class="px-4 py-3 font-semibold">Nama Barang</th>
                                <th class="px-4 py-3 font-semibold">Pelapor (Mahasiswa)</th>
                                <th class="px-4 py-3 font-semibold">Waktu Pengambilan</th>
                                <th class="px-4 py-3 font-semibold rounded-tr-lg w-24 text-center">Aksi Hapus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $q3 = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id=u.id WHERE b.status = 'selesai' ORDER BY b.tanggal_kembali DESC");
                            if ($q3 && mysqli_num_rows($q3) > 0):
                                while ($dn = mysqli_fetch_assoc($q3)):
                            ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="px-4 py-3">
                                    <?php if (!empty($dn['foto'])): ?>
                                        <a href="<?= htmlspecialchars($dn['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($dn['foto']); ?>" class="w-10 h-10 object-cover rounded-lg border border-slate-200 grayscale opacity-75"></a>
                                    <?php else: ?>
                                        <div class="w-10 h-10 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-500"><?= htmlspecialchars($dn['nama_barang']); ?></td>
                                <td class="px-4 py-3 text-slate-500"><?= htmlspecialchars($dn['nama_lengkap']); ?></td>
                                <td class="px-4 py-3 text-slate-500"><?= !empty($dn['tanggal_kembali']) ? date('d M Y, H:i', strtotime($dn['tanggal_kembali'])) : '-'; ?></td>
                                <td class="px-4 py-3 text-center">
                                    <a href="admin_verifikasi.php?action=hapus&id=<?= intval($dn['id']); ?>" onclick="return confirmLink(event, 'Yakin ingin menghapus data riwayat ini permanen?')" class="text-red-500 hover:text-white bg-red-50 hover:bg-red-500 border border-red-200 hover:border-red-500 px-3 py-1.5 rounded-lg font-bold text-xs transition">🗑️ Hapus</a>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                            <tr><td colspan="5" class="py-8 text-center text-slate-400 text-sm">Belum ada riwayat pengembalian barang.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Modal Konfirmasi Seragam (Laptop & HP) -->
    <div id="customConfirmModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/55 p-4" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
        <div class="bg-[#1f2229] text-white rounded-2xl shadow-2xl w-full max-w-sm p-5 border border-slate-700/70 space-y-4">
            <div class="space-y-1.5">
                <h3 id="confirmTitle" class="text-sm font-bold tracking-wide text-slate-100">lostandfound.kesug.com</h3>
                <p id="confirmMessage" class="text-sm text-slate-300 leading-relaxed"></p>
            </div>
            <div class="flex justify-end gap-2.5 pt-1">
                <button type="button" id="confirmCancelBtn" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-300 hover:text-white hover:bg-slate-700/70 transition cursor-pointer">Batal</button>
                <button type="button" id="confirmOkBtn" class="px-5 py-2 rounded-xl text-xs font-bold bg-indigo-200 hover:bg-indigo-300 text-slate-900 transition cursor-pointer">OK</button>
            </div>
        </div>
    </div>

    <script>
        let _pendingConfirmCallback = null;

        function openConfirm(message, onConfirm) {
            const modal = document.getElementById('customConfirmModal');
            document.getElementById('confirmMessage').textContent = message;
            _pendingConfirmCallback = onConfirm;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeConfirm() {
            const modal = document.getElementById('customConfirmModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            _pendingConfirmCallback = null;
        }

        function confirmLink(e, message) {
            e.preventDefault();
            const href = e.currentTarget.getAttribute('href');
            openConfirm(message, function () {
                if (href && href.indexOf('admin_verifikasi.php?action=') !== -1) {
                    sessionStorage.setItem('admin_scroll_y', String(window.scrollY));
                }
                window.location.href = href;
            });
            return false;
        }

        function confirmForm(e, message) {
            const form = e.currentTarget;
            if (form.dataset.confirmed === '1') {
                return true;
            }
            e.preventDefault();
            openConfirm(message, function () {
                form.dataset.confirmed = '1';
                form.submit();
            });
            return false;
        }

        document.getElementById('confirmCancelBtn').addEventListener('click', closeConfirm);
        document.getElementById('confirmOkBtn').addEventListener('click', function () {
            const cb = _pendingConfirmCallback;
            closeConfirm();
            if (typeof cb === 'function') cb();
        });
        document.getElementById('customConfirmModal').addEventListener('click', function (e) {
            if (e.target === this) closeConfirm();
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeConfirm();
        });

        function bukaDetail(tanggal, lokasi, ciri) {
            document.getElementById('mdl_tanggal').innerText = tanggal;
            document.getElementById('mdl_lokasi').innerText = lokasi;
            document.getElementById('mdl_ciri').innerText = ciri;
            document.getElementById('modalDetail').showModal();
        }

        // Pertahankan posisi scroll tepat di baris aksi setelah reload agar admin tidak perlu scroll ulang
        document.querySelectorAll('a[href*="admin_verifikasi.php?action="]').forEach(function (link) {
            if (link.hasAttribute('onclick')) return;
            link.addEventListener('click', function () {
                sessionStorage.setItem('admin_scroll_y', String(window.scrollY));
            });
        });

        window.addEventListener('DOMContentLoaded', function () {
            const savedY = sessionStorage.getItem('admin_scroll_y');
            if (savedY !== null) {
                sessionStorage.removeItem('admin_scroll_y');
                window.scrollTo({ top: parseInt(savedY, 10) || 0, behavior: 'instant' });
            }
            const banner = document.getElementById('notifBanner');
            if (banner) {
                setTimeout(function () { banner.style.opacity = '0'; setTimeout(() => banner.remove(), 500); }, 4500);
            }
        });
    </script>
</body>
</html>
