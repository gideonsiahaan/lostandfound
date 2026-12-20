<?php
/**
 * Helper validasi upload foto barang (client + server defense).
 * Hanya menerima file foto JPG, JPEG, PNG, atau WEBP maksimal 2 MB.
 */
function validasi_dan_upload_foto($file, $wajib = false) {
    if (!isset($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($wajib) {
            return ['ok' => false, 'path' => '', 'error' => 'Foto barang wajib diunggah (format JPG, JPEG, PNG, atau WEBP).'];
        }
        return ['ok' => true, 'path' => '', 'error' => ''];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'Terjadi kesalahan saat mengunggah file foto (kode error: ' . intval($file['error']) . ').'];
    }

    $max_size = 2 * 1024 * 1024; // 2 MB
    if ($file['size'] > $max_size) {
        return ['ok' => false, 'path' => '', 'error' => 'Ukuran file terlalu besar! Maksimal ukuran foto adalah 2 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed_ext, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Format file ditolak! File harus berupa FOTO (JPG, JPEG, PNG, atau WEBP), bukan PDF atau dokumen lain.'];
    }

    // Validasi MIME type asli isi file (anti file spoofing / rename .pdf jadi .jpg)
    $allowed_mime = ['image/jpeg', 'image/png', 'image/webp'];
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed_mime, true)) {
            return ['ok' => false, 'path' => '', 'error' => 'Isi file bukan gambar foto yang valid! Pastikan Anda mengunggah file foto asli (JPG, PNG, atau WEBP).'];
        }
    }

    $img_info = @getimagesize($file['tmp_name']);
    if ($img_info === false || !in_array($img_info['mime'], $allowed_mime, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'File tidak dikenali sebagai foto gambar yang valid. Unggahan ditolak.'];
    }

    if (!is_dir('uploads')) {
        mkdir('uploads', 0755, true);
    }

    $safe_name = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($file['name']));
    $dest_file = "uploads/" . time() . '_' . $safe_name;

    if (!move_uploaded_file($file['tmp_name'], $dest_file)) {
        return ['ok' => false, 'path' => '', 'error' => 'Gagal menyimpan file foto ke server.'];
    }

    return ['ok' => true, 'path' => $dest_file, 'error' => ''];
}
?>
