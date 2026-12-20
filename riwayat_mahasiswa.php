<?php
include 'koneksi.php';
include 'mahasiswa_nav.php';

// Proses hapus laporan milik sendiri (UC-07 Kelola Riwayat Laporan)
// Hanya laporan berstatus menunggu atau tersedia yang boleh dihapus; laporan diklaim/selesai dikunci untuk integritas validasi Admin
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    mysqli_query($conn, "DELETE FROM barang WHERE id='$id' AND user_id='$user_id' AND status IN ('menunggu', 'tersedia')");
    if (mysqli_affected_rows($conn) > 0) {
        $_SESSION['notif'] = "Laporan berhasil dihapus dari riwayat Anda.";
        $_SESSION['notif_type'] = "success";
    } else {
        $_SESSION['notif'] = "Laporan tidak dapat dihapus (bukan milik Anda atau sedang dalam proses klaim/selesai).";
        $_SESSION['notif_type'] = "error";
    }
    header("Location: riwayat_mahasiswa.php");
    exit;
}

$filter_jenis = isset($_GET['jenis']) ? $_GET['jenis'] : 'semua';
$where = "user_id='$user_id'";
if ($filter_jenis === 'temuan') {
    $where .= " AND jenis_laporan='temuan'";
} elseif ($filter_jenis === 'hilang') {
    $where .= " AND jenis_laporan='hilang'";
}

$q_riwayat = mysqli_query($conn, "SELECT * FROM barang WHERE $where ORDER BY id DESC");
$cek_setuju = mysqli_query($conn, "SELECT id FROM barang WHERE user_id='$user_id' AND status='tersedia' AND jenis_laporan='temuan'");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Laporan Saya - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-6xl mx-auto space-y-6">
        <?php render_mahasiswa_header($current_page, $nama_display); ?>

        <?php if ($cek_setuju && mysqli_num_rows($cek_setuju) > 0): ?>
        <div class="bg-amber-50 border border-amber-200 p-4 rounded-2xl flex items-start gap-3">
            <span class="text-xl">📢</span>
            <div class="text-xs text-amber-950 leading-relaxed">
                <p class="font-bold text-amber-800 text-sm">Instruksi Penyerahan Barang Ditemukan</p>
                <p class="mt-1">Terima kasih atas kejujuran Anda! Laporan barang ditemukan Anda telah disetujui Admin. Mohon segera menyerahkan/menitipkan fisik barang tersebut ke <b>Kantor Admin</b> agar aman.</p>
            </div>
        </div>
        <?php endif; ?>

        <section class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-800">Riwayat Laporan Saya</h2>
                    <p class="text-xs text-slate-500">Pantau status verifikasi laporan barang ditemukan maupun laporan kehilangan yang Anda kirimkan.</p>
                </div>
                <div class="flex gap-2 text-xs font-bold">
                    <a href="riwayat_mahasiswa.php?jenis=semua" class="px-3 py-1.5 rounded-lg <?= $filter_jenis === 'semua' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Semua</a>
                    <a href="riwayat_mahasiswa.php?jenis=temuan" class="px-3 py-1.5 rounded-lg <?= $filter_jenis === 'temuan' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Barang Ditemukan</a>
                    <a href="riwayat_mahasiswa.php?jenis=hilang" class="px-3 py-1.5 rounded-lg <?= $filter_jenis === 'hilang' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-600'; ?>">Kehilangan Barang</a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead>
                        <tr class="text-slate-500 border-b border-slate-200 bg-slate-50">
                            <th class="px-4 py-3 font-semibold w-16">Foto</th>
                            <th class="px-4 py-3 font-semibold">Jenis Laporan</th>
                            <th class="px-4 py-3 font-semibold">Nama &amp; Lokasi</th>
                            <th class="px-4 py-3 font-semibold">Ciri Khusus</th>
                            <th class="px-4 py-3 font-semibold">Status Validasi</th>
                            <th class="px-4 py-3 font-semibold text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($q_riwayat && mysqli_num_rows($q_riwayat) > 0):
                            while ($r = mysqli_fetch_assoc($q_riwayat)): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <?php if (!empty($r['foto'])): ?>
                                    <a href="<?= htmlspecialchars($r['foto']); ?>" target="_blank"><img src="<?= htmlspecialchars($r['foto']); ?>" class="w-11 h-11 object-cover rounded-lg border border-slate-200"></a>
                                <?php else: ?>
                                    <div class="w-11 h-11 bg-slate-100 text-slate-400 flex items-center justify-center text-[9px] rounded-lg border border-slate-200">No Foto</div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <?php if ($r['jenis_laporan'] === 'temuan'): ?>
                                    <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase">Barang Ditemukan</span>
                                <?php else: ?>
                                    <span class="bg-rose-50 text-rose-700 border border-rose-200 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase">Kehilangan Barang</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-slate-800"><?= htmlspecialchars($r['nama_barang']); ?></span><br>
                                <span class="text-indigo-600 text-xs font-medium">📍 <?= htmlspecialchars($r['lokasi']); ?></span>
                                <span class="text-slate-400 text-[11px] block">📅 <?= date('d M Y', strtotime($r['tanggal'])); ?></span>
                            </td>
                            <td class="px-4 py-3 text-slate-500 text-xs max-w-[180px] truncate" title="<?= htmlspecialchars($r['ciri_ciri']); ?>">
                                "<?= htmlspecialchars($r['ciri_ciri']); ?>"
                            </td>
                            <td class="px-4 py-3">
                                <?php
                                if ($r['status'] === 'selesai' || $r['status'] === 'diambil') {
                                    echo '<span class="text-indigo-700 bg-indigo-100 px-2.5 py-1 rounded-md font-bold text-[10px] uppercase">Kasus Selesai</span>';
                                } elseif ($r['status'] === 'diklaim') {
                                    echo '<span class="text-blue-700 bg-blue-100 px-2.5 py-1 rounded-md font-bold text-[10px] uppercase">Sedang Diklaim (Validasi Admin)</span>';
                                } elseif ($r['status'] === 'tersedia') {
                                    $lbl = ($r['jenis_laporan'] === 'temuan') ? 'Disetujui Admin (Tersedia)' : 'Disetujui Admin (Aktif Mencari)';
                                    echo '<span class="text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded-md font-bold text-[10px] uppercase">' . $lbl . '</span>';
                                } else {
                                    echo '<span class="text-amber-700 bg-amber-100 px-2.5 py-1 rounded-md font-bold text-[10px] uppercase">Menunggu Persetujuan Admin</span>';
                                }
                                ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <?php if ($r['status'] === 'diklaim' || $r['status'] === 'selesai' || $r['status'] === 'diambil'): ?>
                                    <span class="text-slate-400 bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-lg font-semibold text-xs inline-block cursor-not-allowed" title="Laporan yang sedang diklaim atau sudah selesai tidak dapat dihapus">Terkunci</span>
                                <?php else: ?>
                                    <a href="riwayat_mahasiswa.php?action=hapus&id=<?= intval($r['id']); ?>" onclick="return confirmLink(event, 'Yakin ingin menghapus laporan ini?')" class="text-red-500 hover:text-white hover:bg-red-500 border border-red-200 px-3 py-1.5 rounded-lg font-bold text-xs transition">Hapus</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; else: ?>
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 text-sm">Belum ada riwayat laporan yang Anda kirimkan.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</body>
</html>
