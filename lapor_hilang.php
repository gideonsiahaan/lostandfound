<?php
include 'koneksi.php';
include 'mahasiswa_nav.php';
include 'upload_helper.php';

if (isset($_POST['laporkan'])) {
    $nama_barang = mysqli_real_escape_string($conn, trim($_POST['nama_barang']));
    $lokasi = mysqli_real_escape_string($conn, trim($_POST['lokasi']));
    $tanggal = date('Y-m-d');
    $ciri_ciri = mysqli_real_escape_string($conn, trim($_POST['ciri_ciri']));

    // Foto opsional untuk laporan kehilangan, namun JIKA diunggah wajib berupa gambar valid (tolak PDF/non-gambar)
    $upload = validasi_dan_upload_foto($_FILES['foto'], false);
    if (!$upload['ok']) {
        $_SESSION['notif'] = $upload['error'];
        $_SESSION['notif_type'] = "error";
        header("Location: lapor_hilang.php");
        exit;
    }

    $target_file = mysqli_real_escape_string($conn, $upload['path']);
    mysqli_query($conn, "INSERT INTO barang (user_id, jenis_laporan, nama_barang, lokasi, tanggal, ciri_ciri, foto, status) VALUES ('$user_id', 'hilang', '$nama_barang', '$lokasi', '$tanggal', '$ciri_ciri', '$target_file', 'menunggu')");
    $_SESSION['notif'] = "Ajuan laporan kehilangan barang berhasil terkirim! Menunggu persetujuan Admin.";
    $_SESSION['notif_type'] = "success";
    header("Location: riwayat_mahasiswa.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporkan Kehilangan Barang - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background-color: #fff0f2; }</style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-4xl mx-auto space-y-6">
        <?php render_mahasiswa_header($current_page, $nama_display); ?>

        <section class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-rose-100 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-xl font-bold text-rose-600">Form Laporan Kehilangan Barang</h2>
                <p class="text-xs text-slate-500 mt-1">Ajukan laporan barang milik Anda yang hilang agar tercatat oleh Admin dan memudahkan pencocokan.</p>
            </div>

            <form id="formHilang" action="lapor_hilang.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Nama Barang Hilang</label>
                        <input type="text" name="nama_barang" placeholder="Contoh: Dompet Kulit, HP, KTM" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-rose-400">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Perkiraan Lokasi Hilang</label>
                        <input type="text" name="lokasi" placeholder="Contoh: Ruang Kelas U-107, Parkiran" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-rose-400">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Kejadian <span class="text-[10px] font-normal text-slate-400">(Otomatis Hari Ini)</span></label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" readonly required class="w-full px-3.5 py-2.5 bg-slate-100 text-slate-500 border border-slate-200 rounded-xl cursor-not-allowed focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Ciri-ciri Khusus Kepemilikan</label>
                    <textarea name="ciri_ciri" placeholder="Sebutkan ciri fisik khusus, stiker, isi di dalam barang..." required rows="3" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-rose-400"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Referensi Barang (Opsional — Hanya JPG, JPEG, PNG, WEBP Maks. 2 MB)</label>
                    <input type="file" id="fotoHilang" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-rose-50 file:text-rose-700 hover:file:bg-rose-100 border border-slate-200 rounded-xl p-1.5 bg-slate-50">
                    <p id="errFotoHilang" class="hidden text-xs text-red-600 font-semibold mt-1.5"></p>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <button type="submit" name="laporkan" class="flex-1 bg-[#ff0055] hover:bg-rose-700 text-white font-bold py-3 px-6 rounded-xl transition shadow-md cursor-pointer">Kirim Laporan Kehilangan</button>
                    <a href="cari_barang.php" class="text-center bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold py-3 px-5 rounded-xl transition">Cari di Barang Ditemukan</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        const inputFoto = document.getElementById('fotoHilang');
        const errEl = document.getElementById('errFotoHilang');
        const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
        const allowedExts = ['jpg', 'jpeg', 'png', 'webp'];

        function validasiFotoClient() {
            errEl.classList.add('hidden');
            errEl.textContent = '';
            if (!inputFoto.files || inputFoto.files.length === 0) return true;
            const file = inputFoto.files[0];
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowedExts.includes(ext) || (file.type && !allowedTypes.includes(file.type))) {
                errEl.textContent = '⚠️ Format file ditolak! Hanya file foto (JPG, JPEG, PNG, WEBP) yang diizinkan, bukan PDF atau dokumen lain.';
                errEl.classList.remove('hidden');
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                errEl.textContent = '⚠️ Ukuran foto maksimal 2 MB.';
                errEl.classList.remove('hidden');
                return false;
            }
            return true;
        }

        inputFoto.addEventListener('change', validasiFotoClient);
        document.getElementById('formHilang').addEventListener('submit', function(e) {
            if (!validasiFotoClient()) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
