<?php
/**
 * ==========================================================
 * PAWHOME — HALAMAN LOGIN ADMIN (& LOGOUT TERPADU)
 * Lokasi file: admin/login.php
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/../koneksi.php';

/* ==========================================================
   1. PROSES LOGOUT (admin/login.php?logout=1)
   ========================================================== */
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_name']);
    session_regenerate_id(true);
    set_flash('Kamu berhasil keluar dari Panel Admin.');
    header('Location: login.php');
    exit;
}

// Jika sudah login, langsung arahkan ke Dashboard Admin
if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

/* ==========================================================
   2. PROSES AUTENTIKASI LOGIN (POST -> MYSQL)
   ========================================================== */
$errorMsg     = '';
$lastUsername = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username     = trim($_POST['username'] ?? '');
    $password     = (string) ($_POST['password'] ?? '');
    $lastUsername = $username;

    if ($username === '' || $password === '') {
        $errorMsg = 'Username dan password wajib diisi.';
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT id, username, password, nama_lengkap
                 FROM admins
                 WHERE username = ?
                 LIMIT 1"
            );
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $admin  = $result->fetch_assoc();
            $stmt->close();

            $isValid = false;
            if ($admin) {
                $storedHash = (string) $admin['password'];
                $sha256Hash = hash('sha256', $password);

                // Mendukung hash SHA-256 (sesuai database.sql) maupun bcrypt password_hash()
                if (hash_equals(strtolower($storedHash), strtolower($sha256Hash)) || password_verify($password, $storedHash)) {
                    $isValid = true;
                }
            }

            if ($isValid) {
                session_regenerate_id(true);
                $_SESSION['admin_id']       = (int) $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name']     = $admin['nama_lengkap'];

                set_flash('Selamat datang kembali, ' . $admin['nama_lengkap'] . '!');
                header('Location: dashboard.php');
                exit;
            }

            $errorMsg = 'Username atau password salah. Silakan periksa kembali.';
        } catch (Throwable $e) {
            $errorMsg = 'Terjadi kendala saat memverifikasi akun. Coba beberapa saat lagi.';
        }
    }
}

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — PawHome</title>

    <!-- Sinkronisasi tema gelap/terang sebelum render agar bebas kedip -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('pawhome_theme');
                if (saved === 'light') document.documentElement.classList.remove('dark');
                else document.documentElement.classList.add('dark');
            } catch (e) {}
        })();
    </script>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['"Plus Jakarta Sans"', 'sans-serif']
                    }
                }
            }
        };
    </script>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Stylesheet Liquid Glass PawHome -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="min-h-screen flex flex-col">

    <!-- ==========================================
         COMPACT FLOATING HEADER
         ========================================== -->
    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 lg:px-8 pointer-events-none">
        <nav class="max-w-[1380px] mx-auto liquid-glass rounded-full px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 pointer-events-auto">
            <a href="../index.php" class="flex items-center gap-2.5 pl-1 pr-2 group">
                <div class="w-9 h-9 rounded-full bg-accent text-white flex items-center justify-center shadow-md shadow-[#D47A42]/30 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="7.5" cy="8.5" r="2"/>
                        <circle cx="12" cy="6.5" r="2.1"/>
                        <circle cx="16.5" cy="8.5" r="2"/>
                        <circle cx="19" cy="12.5" r="1.7"/>
                        <path d="M12 10.5c-3.1 0-5.4 2.5-5.4 5.1 0 1.8 1.3 2.9 3 2.9 1 0 1.7-.4 2.4-.4s1.4.4 2.4.4c1.7 0 3-1.1 3-2.9 0-2.6-2.3-5.1-5.4-5.1z"/>
                    </svg>
                </div>
                <span class="font-heading font-extrabold text-lg tracking-tight text-main">Paw<span class="text-accent">Home</span></span>
            </a>

            <div class="flex items-center gap-2">
                <a href="../index.php"
                    class="btn-press glass-input px-4 py-2 rounded-full text-xs font-heading font-bold text-main hover:text-accent hover:border-[#E58D54] inline-flex items-center gap-1.5">
                    <span>←</span>
                    <span>Kembali ke Beranda</span>
                </a>

                <button type="button" id="themeToggleBtn" onclick="toggleTheme()" aria-label="Ganti Tema Terang/Gelap"
                    class="btn-press glass-input w-9 h-9 rounded-full flex items-center justify-center text-main hover:text-accent">
                    <svg id="iconSun" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4"/>
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"/>
                    </svg>
                    <svg id="iconMoon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"/>
                    </svg>
                </button>
            </div>
        </nav>
    </header>

    <!-- ==========================================
         MAIN LOGIN CARD
         ========================================== -->
    <main class="flex-1 flex items-center justify-center pt-28 pb-16 px-4 sm:px-6 page-enter">
        <div class="w-full max-w-md relative">
            <!-- Subtle ambient glow behind card -->
            <div class="pointer-events-none absolute -top-12 -right-12 w-56 h-56 rounded-full opacity-20 blur-3xl" style="background: radial-gradient(circle, #E58D54 0%, transparent 70%);"></div>

            <section class="relative z-10 liquid-glass rounded-[32px] p-7 sm:p-9 space-y-6">
                <!-- Header -->
                <div class="text-center space-y-2">
                    <div class="w-14 h-14 rounded-2xl bg-accent-soft text-accent mx-auto flex items-center justify-center border border-[#E58D54]/25">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="3"/>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 11V7a5 5 0 0110 0v4"/>
                        </svg>
                    </div>
                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main pt-1">
                        Panel Admin
                    </h1>
                    <p class="text-xs sm:text-sm text-muted">
                        Masuk untuk mengelola katalog anabul, verifikasi pengajuan adopsi, dan laporan rescue.
                    </p>
                </div>

                <!-- Error Banner -->
                <?php if ($errorMsg !== ''): ?>
                    <div role="alert" class="rounded-2xl px-4 py-3 bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs sm:text-sm font-medium flex items-start gap-2.5">
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="9"/>
                            <path stroke-linecap="round" d="M12 8v4m0 4h.01"/>
                        </svg>
                        <span><?= e($errorMsg) ?></span>
                    </div>
                <?php endif; ?>

                <!-- Login Form -->
                <form method="POST" action="login.php" class="space-y-4">
                    <div>
                        <label for="username" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Username</label>
                        <input id="username" name="username" type="text" required autocomplete="username" autofocus
                            value="<?= e($lastUsername) ?>"
                            placeholder="Masukkan username admin"
                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Password</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" required autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="glass-input w-full pl-4 pr-12 py-3 rounded-2xl text-sm">
                            <button type="button" id="togglePasswordBtn" aria-label="Tampilkan atau sembunyikan password"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full flex items-center justify-center text-muted hover:text-accent transition-colors">
                                <svg id="eyeOpenIcon" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M1.5 12s4-7 10.5-7 10.5 7 10.5 7-4 7-10.5 7S1.5 12 1.5 12z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="eyeOffIcon" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 102.83 2.83M9.88 5.09A10.94 10.94 0 0112 5c6.5 0 10.5 7 10.5 7a18.2 18.2 0 01-4.12 4.82M6.61 6.61A18.3 18.3 0 001.5 12s4 7 10.5 7a10.7 10.7 0 004.39-.91"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                        class="btn-press w-full bg-accent text-white font-heading font-bold text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25 mt-2">
                        Masuk ke Dashboard →
                    </button>
                </form>

                <!-- Demo Credentials Helper Box -->
                <div class="glass-input rounded-2xl p-4 text-xs text-muted space-y-1.5">
                    <p class="font-heading font-bold text-main">Akun Default (Database Awal):</p>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span>Username: <strong class="text-accent font-mono">admin</strong></span>
                        <span>Password: <strong class="text-accent font-mono">admin123</strong></span>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 liquid-glass-strong px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-semibold text-main shadow-2xl translate-y-20 opacity-0 pointer-events-none transition-all duration-300"></div>

    <script>
        window.PAWHOME_FLASH = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;

        // Toggle tampilkan / sembunyikan password pada form login
        (function () {
            const btn = document.getElementById('togglePasswordBtn');
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('eyeOpenIcon');
            const eyeOff = document.getElementById('eyeOffIcon');
            if (!btn || !input) return;

            btn.addEventListener('click', function () {
                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                if (eyeOpen) eyeOpen.classList.toggle('hidden', isHidden);
                if (eyeOff) eyeOff.classList.toggle('hidden', !isHidden);
            });
        })();
    </script>
    <script src="../assets/js/app.js"></script>
</body>
</html>