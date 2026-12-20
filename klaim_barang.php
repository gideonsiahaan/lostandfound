<?php
include 'koneksi.php';
include 'mahasiswa_nav.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : (isset($_POST['id']) ? intval($_POST['id']) : 0);

if ($id <= 0) {
    $_SESSION['notif'] = "ID barang tidak valid untuk diajukan klaim.";
    $_SESSION['notif_type'] = "error";
    header("Location: cari_barang.php");
    exit;
}

// Proses konfirmasi ajuan klaim (UC-06 Ajukan Klaim Barang)
if (isset($_POST['konfirmasi_klaim'])) {
    mysqli_query($conn, "UPDATE barang SET status='diklaim' WHERE id='$id' AND jenis_laporan='temuan' AND status='tersedia'");
    if (mysqli_affected_rows($conn) > 0) {
        $_SESSION['notif'] = "Ajuan klaim berhasil dikirim! Status barang kini menunggu validasi Admin. Silakan bawa bukti kepemilikan Anda ke Kantor Admin.";
        $_SESSION['notif_type'] = "success";
    } else {
        $_SESSION['notif'] = "Gagal mengajukan klaim. Barang kemungkinan sudah diklaim pihak lain atau tidak lagi tersedia.";
        $_SESSION['notif_type'] = "error";
    }
    header("Location: cari_barang.php");
    exit;
}

$q = mysqli_query($conn, "SELECT b.*, u.nama_lengkap FROM barang b JOIN users u ON b.user_id = u.id WHERE b.id='$id' AND b.jenis_laporan='temuan' AND b.status='tersedia' LIMIT 1");
if (!$q || mysqli_num_rows($q) === 0) {
    $_SESSION['notif'] = "Barang tidak ditemukan atau sudah dalam proses klaim/selesai.";
    $_SESSION['notif_type'] = "error";
    header("Location: cari_barang.php");
    exit;
}
$item = mysqli_fetch_assoc($q);
$foto_url = !empty($item['foto']) ? htmlspecialchars($item['foto']) : 'https://placehold.co/600x400?text=No+Foto';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Klaim Barang - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background-color: #f1f5f9; }</style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-4xl mx-auto space-y-6">
        <?php render_mahasiswa_header($current_page, $nama_display); ?>

        <div class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-slate-100 space-y-6">
            <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Konfirmasi Klaim Kepemilikan</span>
                    <h2 class="text-xl font-bold text-slate-900 mt-0.5">Ajukan Klaim Barang Ditemukan</h2>
                </div>
                <a href="cari_barang.php" class="text-xs font-bold text-slate-600 hover:text-indigo-700 bg-slate-100 px-3.5 py-2 rounded-xl transition">&larr; Kembali ke Pencarian</a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                <div class="md:col-span-5">
                    <img src="<?= $foto_url; ?>" alt="<?= htmlspecialchars($item['nama_barang']); ?>" class="w-full h-64 object-cover rounded-2xl border border-slate-200 shadow-xs">
                </div>
                <div class="md:col-span-7 space-y-4">
                    <div>
                        <span class="text-[11px] font-bold text-emerald-700 bg-emerald-100 px-2.5 py-1 rounded uppercase">Status: Tersedia untuk Diklaim</span>
                        <h3 class="text-2xl font-black text-slate-900 mt-2"><?= htmlspecialchars($item['nama_barang']); ?></h3>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-sm">
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Lokasi Ditemukan</span>
                            <span class="font-semibold text-slate-800">📍 <?= htmlspecialchars($item['lokasi']); ?></span>
                        </div>
                        <div class="bg-slate-50 p-3 rounded-xl border border-slate-100">
                            <span class="block text-[10px] font-bold uppercase text-slate-400">Tanggal Ditemukan</span>
                            <span class="font-semibold text-slate-800">📅 <?= date('d M Y', strtotime($item['tanggal'])); ?></span>
                        </div>
                    </div>

                    <div class="bg-slate-50 p-4 rounded-xl border border-slate-100 text-sm">
                        <span class="block text-[10px] font-bold uppercase text-slate-400 mb-1">Ciri-Ciri Khusus Barang</span>
                        <p class="text-slate-700 whitespace-pre-line"><?= htmlspecialchars($item['ciri_ciri']); ?></p>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl text-xs text-amber-900 leading-relaxed">
                        <b>Perhatian Sebelum Mengajukan Klaim:</b> Pastikan ciri-ciri di atas benar-benar sesuai dengan barang milik Anda. Setelah menekan tombol klaim, Anda wajib mendatangi <b>Kantor Admin</b> dengan membawa Kartu Tanda Mahasiswa (KTM) dan bukti kepemilikan yang sah.
                    </div>

                    <form action="klaim_barang.php?id=<?= intval($item['id']); ?>" method="POST" onsubmit="return confirmForm(event, 'Apakah Anda yakin ingin mengajukan klaim atas barang ini? Status barang akan dikunci untuk validasi Admin.')">
                        <input type="hidden" name="id" value="<?= intval($item['id']); ?>">
                        <input type="hidden" name="konfirmasi_klaim" value="1">
                        <button type="submit" name="konfirmasi_klaim" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3.5 px-6 rounded-xl shadow-md transition cursor-pointer">✅ Konfirmasi &amp; Ajukan Klaim Barang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
