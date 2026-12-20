<?php
include 'koneksi.php';
include 'mahasiswa_nav.php';
include 'upload_helper.php';

if (isset($_POST['laporkan'])) {
    $nama_barang = mysqli_real_escape_string($conn, trim($_POST['nama_barang']));
    $lokasi = mysqli_real_escape_string($conn, trim($_POST['lokasi']));
    $tanggal = date('Y-m-d');
    $ciri_ciri = mysqli_real_escape_string($conn, trim($_POST['ciri_ciri']));

    // Validasi ketat file foto wajib (menolak PDF dan file non-gambar)
    $upload = validasi_dan_upload_foto($_FILES['foto'], true);
    if (!$upload['ok']) {
        $_SESSION['notif'] = $upload['error'];
        $_SESSION['notif_type'] = "error";
        header("Location: lapor_temuan.php");
        exit;
    }

    $target_file = mysqli_real_escape_string($conn, $upload['path']);
    mysqli_query($conn, "INSERT INTO barang (user_id, jenis_laporan, nama_barang, lokasi, tanggal, ciri_ciri, foto, status) VALUES ('$user_id', 'temuan', '$nama_barang', '$lokasi', '$tanggal', '$ciri_ciri', '$target_file', 'menunggu')");
    $_SESSION['notif'] = "Ajuan laporan barang ditemukan berhasil terkirim! Menunggu persetujuan Admin.";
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
    <title>Laporkan Barang Ditemukan - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background-color: #eaf7ed; }</style>
</head>
<body class="text-slate-800 min-h-screen p-4 md:p-8 font-sans">
    <div class="max-w-4xl mx-auto space-y-6">
        <?php render_mahasiswa_header($current_page, $nama_display); ?>

        <section class="bg-white p-6 md:p-8 rounded-2xl shadow-sm border border-emerald-100 space-y-5">
            <div class="border-b border-slate-100 pb-3">
                <h2 class="text-xl font-bold text-emerald-700">Form Laporan Barang Ditemukan</h2>
                <p class="text-xs text-slate-500 mt-1">Laporkan barang yang Anda temukan di area kampus agar dapat diverifikasi Admin dan dicari pemiliknya.</p>
            </div>

            <form id="formTemuan" action="lapor_temuan.php" method="POST" enctype="multipart/form-data" class="space-y-4 text-sm">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Nama Barang Ditemukan</label>
                        <input type="text" name="nama_barang" placeholder="Contoh: Charger Laptop, Kunci Motor" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Lokasi Ditemukan</label>
                        <input type="text" name="lokasi" placeholder="Contoh: Gedung U Lt. 1, Kantin Polmed" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Tanggal Ditemukan <span class="text-[10px] font-normal text-slate-400">(Otomatis Hari Ini)</span></label>
                    <input type="date" name="tanggal" value="<?= date('Y-m-d'); ?>" readonly required class="w-full px-3.5 py-2.5 bg-slate-100 text-slate-500 border border-slate-200 rounded-xl cursor-not-allowed focus:outline-none">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Ciri-ciri Khusus Barang</label>
                    <textarea name="ciri_ciri" placeholder="Sebutkan warna, merk, stiker, atau kondisi fisik barang..." required rows="3" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:border-emerald-500"></textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Foto Barang Ditemukan <span class="text-rose-600">*Wajib Foto (JPG, JPEG, PNG, WEBP — Maks. 2 MB)</span></label>
                    <input type="file" id="fotoTemuan" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required class="w-full text-xs text-slate-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-200 rounded-xl p-1.5 bg-slate-50">
                    <p id="errFotoTemuan" class="hidden text-xs text-red-600 font-semibold mt-1.5"></p>
                </div>

                <div class="pt-2 flex flex-col sm:flex-row gap-3">
                    <button type="submit" name="laporkan" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 px-6 rounded-xl transition shadow-md cursor-pointer">Kirim Laporan Barang Ditemukan</button>
                    <a href="riwayat_mahasiswa.php" class="text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 px-5 rounded-xl transition">Lihat Riwayat Saya</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        const inputFoto = document.getElementById('fotoTemuan');
        const errEl = document.getElementById('errFotoTemuan');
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
        document.getElementById('formTemuan').addEventListener('submit', function(e) {
            if (!validasiFotoClient()) {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
