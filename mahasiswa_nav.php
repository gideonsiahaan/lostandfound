<?php
/**
 * Guard session & Navigation Bar seragam untuk seluruh halaman Mahasiswa.
 */
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['role'])) {
    header("Location: login.php");
    exit;
}

if ($_SESSION['role'] === 'admin') {
    header("Location: admin_verifikasi.php");
    exit;
}

// Normalisasi kompatibilitas role lama (penemu/pemilik) menjadi mahasiswa
if (in_array($_SESSION['role'], ['penemu', 'pemilik'], true)) {
    $_SESSION['role'] = 'mahasiswa';
}

$current_page = basename($_SERVER['PHP_SELF']);
$user_id = intval($_SESSION['user_id']);
$nama_display = !empty($_SESSION['nama_lengkap']) ? $_SESSION['nama_lengkap'] : $_SESSION['username'];

function render_mahasiswa_header($current_page, $nama_display) {
    $menus = [
        'cari_barang.php'       => ['label' => 'Cari Barang Ditemukan',     'icon' => '🔍'],
        'lapor_temuan.php'      => ['label' => 'Laporkan Barang Ditemukan', 'icon' => '📦'],
        'lapor_hilang.php'      => ['label' => 'Laporkan Kehilangan',       'icon' => '📢'],
        'riwayat_mahasiswa.php' => ['label' => 'Riwayat Laporan Saya',      'icon' => '📋'],
    ];
    ?>
    <header class="bg-white p-6 rounded-2xl shadow-sm border border-indigo-100 space-y-5">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-indigo-600">PORTAL MAHASISWA — POLMED</span>
                <h1 class="text-2xl font-bold text-slate-800 mt-1">Sistem Informasi Barang Hilang &amp; Ditemukan</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Pengguna: <span class="font-semibold text-slate-700"><?= htmlspecialchars($nama_display); ?></span>
                    <span class="text-slate-400">(@<?= htmlspecialchars($_SESSION['username']); ?>)</span> |
                    Hak Akses: <span class="text-[10px] font-bold text-indigo-700 bg-indigo-100 px-2 py-0.5 rounded uppercase">MAHASISWA</span>
                </p>
            </div>
            <a href="logout.php" class="bg-[#ff0033] hover:bg-red-700 text-white font-bold px-5 py-2.5 rounded-xl text-sm shadow-md transition w-fit">Keluar Aplikasi (Logout)</a>
        </div>

        <nav class="flex flex-wrap gap-2 pt-4 border-t border-slate-100">
            <?php foreach ($menus as $href => $info):
                $active = ($current_page === $href) || ($current_page === 'klaim_barang.php' && $href === 'cari_barang.php');
                $cls = $active
                    ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/20'
                    : 'bg-slate-100 text-slate-700 hover:bg-indigo-50 hover:text-indigo-700';
            ?>
            <a href="<?= $href; ?>" class="<?= $cls; ?> px-4 py-2 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5">
                <span><?= $info['icon']; ?></span>
                <span><?= $info['label']; ?></span>
            </a>
            <?php endforeach; ?>
        </nav>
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

        window.addEventListener('DOMContentLoaded', function () {
            const banner = document.getElementById('notifBanner');
            if (banner) {
                setTimeout(function () { banner.style.opacity = '0'; setTimeout(() => banner.remove(), 500); }, 4500);
            }
        });
    </script>
    <?php
}
?>
