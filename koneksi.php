<?php
/**
 * ==========================================================
 * PAWHOME — KONEKSI DATABASE & HELPER GLOBAL
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

// Mulai sesi PHP secara aman (untuk login admin & notifikasi toast)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set zona waktu ke WIB (Semarang)
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi database default XAMPP / Laragon
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'pawhome_db';

// Aktifkan pelaporan error mysqli berbasis exception agar mudah ditangani
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Koneksi Database Gagal</title>'
       . '<style>body{font-family:system-ui,sans-serif;background:#18110D;color:#F7EFE9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:24px;}'
       . '.box{max-width:520px;background:#241A14;border:1px solid rgba(255,224,198,.15);border-radius:24px;padding:28px;line-height:1.6;}'
       . 'h1{margin:0 0 8px;color:#E58D54;font-size:20px;}code{background:#140E0A;padding:2px 6px;border-radius:6px;color:#F0A36E;}</style></head>'
       . '<body><div class="box"><h1>Koneksi ke Database Gagal</h1>'
       . '<p>Pastikan <strong>MySQL</strong> di XAMPP/Laragon sudah menyala dan file <code>database.sql</code> sudah diimpor ke database <code>pawhome_db</code>.</p>'
       . '<p style="font-size:12px;color:#A9998E;">Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
       . '</div></body></html>';
    exit;
}

/* ==========================================================
   HELPER KEAMANAN & FORMAT TAMPILAN
   ========================================================== */

/**
 * Escape string agar aman dari XSS saat dicetak di HTML
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Resolusi path gambar hewan (mendukung URL eksternal maupun file lokal di assets/img/)
 * @param string $img    Nilai kolom `img` dari database
 * @param string $prefix Gunakan '../' jika dipanggil dari dalam folder admin/
 */
function resolve_pet_img(?string $img, string $prefix = ''): string
{
    $img = trim((string) $img);
    if ($img === '') {
        return 'https://placehold.co/600x480/2A1E17/E58D54?text=PawHome';
    }
    if (preg_match('/^https?:\/\//i', $img)) {
        return $img;
    }
    if (str_starts_with($img, 'assets/')) {
        return $prefix . $img;
    }
    return $prefix . 'assets/img/' . ltrim($img, '/');
}

/**
 * Ubah timestamp database menjadi teks waktu relatif bahasa Indonesia
 */
function time_ago_id(?string $datetime): string
{
    if (empty($datetime)) {
        return 'Baru saja';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return 'Baru saja';
    }

    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Baru saja';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' menit lalu';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' jam lalu';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' hari lalu';
    }
    return date('d M Y', $timestamp);
}

/**
 * Simpan pesan flash sementara (ditampilkan sebagai Toast di halaman tujuan)
 */
function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['pawhome_flash'] = [
        'message' => $message,
        'type'    => $type,
    ];
}

/**
 * Ambil sekaligus hapus pesan flash agar hanya tampil sekali
 */
function get_flash(): ?array
{
    if (!isset($_SESSION['pawhome_flash'])) {
        return null;
    }
    $flash = $_SESSION['pawhome_flash'];
    unset($_SESSION['pawhome_flash']);
    return $flash;
}

/* ==========================================================
   HELPER AUTENTIKASI ADMIN & BADGE NOTIFIKASI
   ========================================================== */

/**
 * Cek apakah admin sudah login
 */
function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

/**
 * Proteksi halaman khusus admin; arahkan ke login.php jika belum masuk
 */
function require_admin(): void
{
    if (!is_admin_logged_in()) {
        set_flash('Silakan login terlebih dahulu untuk mengakses Panel Admin.', 'info');
        header('Location: login.php');
        exit;
    }
}

/**
 * Hitung total pengajuan adopsi + laporan rescue yang masih berstatus "Menunggu"
 */
function get_pending_count(mysqli $conn): int
{
    try {
        $appRes = $conn->query("SELECT COUNT(*) AS total FROM applications WHERE status = 'Menunggu'");
        $appCount = (int) ($appRes->fetch_assoc()['total'] ?? 0);

        $resRes = $conn->query("SELECT COUNT(*) AS total FROM rescue_reports WHERE status = 'Menunggu'");
        $resCount = (int) ($resRes->fetch_assoc()['total'] ?? 0);

        return $appCount + $resCount;
    } catch (Throwable $e) {
        return 0;
    }
}

/* ==========================================================
   HELPER UPLOAD FOTO HEWAN KE assets/img/
   ========================================================== */

/**
 * Validasi dan simpan file foto hewan ke folder assets/img/
 * Mengembalikan array ['ok' => bool, 'path' => string, 'error' => string]
 */
function upload_pet_image(array $file, string $uploadDir): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'path' => '', 'error' => 'Tidak ada file yang diunggah.'];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'error' => 'Terjadi kesalahan saat mengunggah gambar.'];
    }

    // Batas ukuran maksimal 3 MB
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        return ['ok' => false, 'path' => '', 'error' => 'Ukuran gambar maksimal 3 MB.'];
    }

    $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'path' => '', 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    // Pastikan direktori tujuan tersedia
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'pet_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['ok' => false, 'path' => '', 'error' => 'Gagal menyimpan file gambar ke server.'];
    }

    return [
        'ok'    => true,
        'path'  => 'assets/img/' . $filename,
        'error' => '',
    ];
}