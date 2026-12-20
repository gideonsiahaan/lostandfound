<?php
include 'koneksi.php';

if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_verifikasi.php");
    } else {
        header("Location: cari_barang.php");
    }
    exit;
}

if (isset($_POST['register'])) {
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $raw_password = $_POST['password'];
    // Hanya 2 role pada sistem: mahasiswa & admin (pendaftar baru otomatis mahasiswa)
    $role = 'mahasiswa';
    $nama = mysqli_real_escape_string($conn, trim($_POST['nama_lengkap']));
    $no_hp = mysqli_real_escape_string($conn, trim($_POST['no_hp']));

    if (strlen($raw_password) < 5) {
        $error_msg = "Password minimal harus 5 karakter!";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $no_hp)) {
        $error_msg = "Nomor WhatsApp harus berupa angka (10 hingga 15 digit)!";
    } else {
        $password = password_hash($raw_password, PASSWORD_DEFAULT);
        $cek = mysqli_query($conn, "SELECT id FROM users WHERE username='$username'");
        if (mysqli_num_rows($cek) > 0) {
            $error_msg = "Username '$username' sudah digunakan! Silakan pilih username lain.";
        } else {
            $query = "INSERT INTO users (username, password, role, nama_lengkap, no_hp) VALUES ('$username', '$password', '$role', '$nama', '$no_hp')";
            if (mysqli_query($conn, $query)) {
                echo "<script>alert('Pendaftaran Akun Mahasiswa Berhasil! Silakan login.'); window.location='login.php';</script>";
                exit;
            } else {
                $error_msg = "Gagal mendaftarkan akun: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Mahasiswa - Lost &amp; Found</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <style>body { background: linear-gradient(135deg, #e0e7ff 0%, #fae8ff 50%, #f3e8ff 100%); }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 font-sans">
    <div class="bg-white/90 backdrop-blur-md w-full max-w-md rounded-3xl shadow-2xl p-8 text-slate-800 border border-white/60">
        <div class="text-center mb-6">
            <span class="inline-block bg-indigo-100 text-indigo-700 text-[11px] font-bold px-3 py-1 rounded-full uppercase tracking-wider mb-2">Registrasi Mahasiswa</span>
            <h1 class="text-2xl font-black text-slate-900">DAFTAR AKUN BARU</h1>
            <p class="text-xs text-slate-500 mt-1">Satu akun Mahasiswa untuk melaporkan barang ditemukan, melaporkan kehilangan, mencari barang, dan mengajukan klaim.</p>
        </div>

        <?php if (!empty($error_msg)): ?>
        <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-xs font-medium">
            ⚠️ <?= htmlspecialchars($error_msg); ?>
        </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-3.5" autocomplete="off">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1 uppercase">Username</label>
                    <input type="text" name="username" required placeholder="Contoh: ahmad_f" class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1 uppercase">Password</label>
                    <input type="password" name="password" required minlength="5" placeholder="Min. 5 karakter" class="w-full px-3 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1 uppercase">Nama Lengkap</label>
                <input type="text" name="nama_lengkap" required placeholder="Contoh: Ahmad Fauzi" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1 uppercase">Nomor WhatsApp</label>
                <input type="tel" name="no_hp" required pattern="[0-9]{10,15}" title="Masukkan angka 10 hingga 15 digit" placeholder="Contoh: 081234567890" class="w-full px-4 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>
            <button type="submit" name="register" class="w-full bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white font-bold py-3 rounded-xl text-sm shadow-lg shadow-indigo-600/20 cursor-pointer mt-2 transition">Daftar sebagai Mahasiswa</button>
        </form>
        <div class="text-center pt-4 border-t border-slate-200/80 mt-4">
            <p class="text-xs text-slate-500">Sudah punya akun? <a href="login.php" class="text-indigo-600 font-bold hover:underline">Kembali ke Login</a></p>
        </div>
    </div>
</body>
</html>
