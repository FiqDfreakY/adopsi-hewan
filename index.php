<?php
/**
 * ==========================================================
 * PAWHOME — HALAMAN UTAMA (BERANDA, KATALOG, PANDUAN & RESCUE)
 * Lokasi file: index.php
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/koneksi.php';

/* ==========================================================
   1. PROSES FORM POST (LAPOR RESCUE & DAFTAR FOSTER)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Proses kirim laporan rescue baru ke database
    if ($action === 'rescue') {
        $reporter  = trim($_POST['reporter'] ?? '');
        $phone     = trim($_POST['phone'] ?? '');
        $species   = ($_POST['species'] ?? 'Kucing') === 'Anjing' ? 'Anjing' : 'Kucing';
        $condition = trim($_POST['condition_label'] ?? 'Luka / Sakit');
        $location  = trim($_POST['location'] ?? '');
        $notes     = trim($_POST['notes'] ?? '');

        $allowedConditions = [
            'Luka / Sakit',
            'Anak Hewan Sendirian',
            'Terlantar / Butuh Rumah',
        ];
        if (!in_array($condition, $allowedConditions, true)) {
            $condition = 'Luka / Sakit';
        }

        if ($reporter !== '' && $phone !== '' && $location !== '' && $notes !== '') {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO rescue_reports (reporter, phone, species, condition_label, location, notes, status)
                     VALUES (?, ?, ?, ?, ?, ?, 'Menunggu')"
                );
                $stmt->bind_param('ssssss', $reporter, $phone, $species, $condition, $location, $notes);
                $stmt->execute();
                $stmt->close();

                set_flash('Laporan rescue berhasil dikirim! Tim relawan Semarang segera menindaklanjuti.');
            } catch (Throwable $e) {
                set_flash('Gagal mengirim laporan rescue. Coba beberapa saat lagi.', 'error');
            }
        } else {
            set_flash('Mohon lengkapi semua kolom formulir rescue terlebih dahulu.', 'error');
        }

        header('Location: index.php?view=rescue');
        exit;
    }

    // Proses pendaftaran foster sementara ke database
    if ($action === 'foster') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $area  = trim($_POST['area'] ?? '');

        if ($name !== '' && $phone !== '' && $area !== '') {
            try {
                $stmt = $conn->prepare(
                    "INSERT INTO fosters (name, phone, area, status)
                     VALUES (?, ?, ?, 'Menunggu')"
                );
                $stmt->bind_param('sss', $name, $phone, $area);
                $stmt->execute();
                $stmt->close();

                set_flash("Terima kasih, {$name}! Tim relawan area {$area} segera menghubungimu via WhatsApp.");
            } catch (Throwable $e) {
                set_flash('Gagal menyimpan pendaftaran foster. Coba lagi nanti.', 'error');
            }
        } else {
            set_flash('Mohon lengkapi nama, WhatsApp, dan area tempat tinggal.', 'error');
        }

        header('Location: index.php');
        exit;
    }
}

/* ==========================================================
   2. AMBIL DATA KATALOG HEWAN & LAPORAN RESCUE DARI MYSQL
   ========================================================== */
$allowedViews  = ['beranda', 'katalog', 'panduan', 'rescue'];
$requestedView = $_GET['view'] ?? 'beranda';
$initialView   = in_array($requestedView, $allowedViews, true) ? $requestedView : 'beranda';

$petsData = [];
try {
    $resPets = $conn->query(
        "SELECT id, name, species, breed, age, gender, vaccinated, sterilized, tags, bio, img, status
         FROM pets
         WHERE status = 'Tersedia'
         ORDER BY id DESC"
    );
    while ($row = $resPets->fetch_assoc()) {
        $tagsArray = array_values(array_filter(array_map('trim', explode(',', (string) $row['tags']))));
        $petsData[] = [
            'id'         => (int) $row['id'],
            'name'       => (string) $row['name'],
            'species'    => (string) $row['species'],
            'breed'      => (string) $row['breed'],
            'age'        => (string) $row['age'],
            'gender'     => (string) $row['gender'],
            'vaccinated' => ((int) $row['vaccinated']) === 1,
            'sterilized' => ((int) $row['sterilized']) === 1,
            'tags'       => $tagsArray,
            'bio'        => (string) $row['bio'],
            'img'        => resolve_pet_img($row['img']),
            'status'     => (string) $row['status'],
        ];
    }
} catch (Throwable $e) {
    $petsData = [];
}

$rescueReports = [];
try {
    $resRescues = $conn->query(
        "SELECT id, reporter, phone, species, condition_label, location, notes, status, created_at
         FROM rescue_reports
         ORDER BY created_at DESC
         LIMIT 20"
    );
    while ($row = $resRescues->fetch_assoc()) {
        $rescueReports[] = $row;
    }
} catch (Throwable $e) {
    $rescueReports = [];
}

$pendingCount = get_pending_count($conn);
$flash        = get_flash();
$adminUrl     = is_admin_logged_in() ? 'admin/dashboard.php' : 'admin/login.php';
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PawHome — Adopsi Hewan Peliharaan</title>

    <!-- Favicon Logo Tapak Kaki PawHome -->
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22g%22%20x1%3D%220%25%22%20y1%3D%220%25%22%20x2%3D%22100%25%22%20y2%3D%22100%25%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%23EA965E%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23D47A42%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20rx%3D%2232%22%20fill%3D%22url(%23g)%22%2F%3E%3Cg%20fill%3D%22%23FFFFFF%22%20transform%3D%22translate(8%2C8)%20scale(2)%22%3E%3Ccircle%20cx%3D%227.5%22%20cy%3D%228.5%22%20r%3D%222%22%2F%3E%3Ccircle%20cx%3D%2212%22%20cy%3D%226.5%22%20r%3D%222.1%22%2F%3E%3Ccircle%20cx%3D%2216.5%22%20cy%3D%228.5%22%20r%3D%222%22%2F%3E%3Ccircle%20cx%3D%2219%22%20cy%3D%2212.5%22%20r%3D%221.7%22%2F%3E%3Cpath%20d%3D%22M12%2010.5c-3.1%200-5.4%202.5-5.4%205.1%200%201.8%201.3%202.9%203%202.9%201%200%201.7-.4%202.4-.4s1.4.4%202.4.4c1.7%200%203-1.1%203-2.9%200-2.6-2.3-5.1-5.4-5.1z%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E">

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

    <!-- Google Fonts: Plus Jakarta Sans & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">

    <!-- Stylesheet Liquid Glass PawHome -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="min-h-screen flex flex-col" data-initial-view="<?= e($initialView) ?>">

    <!-- ==========================================
         FLOATING LIQUID GLASS NAVBAR
         ========================================== -->
    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 lg:px-8 pointer-events-none">
        <nav class="max-w-[1380px] mx-auto liquid-glass rounded-full px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 pointer-events-auto">
            <!-- Brand -->
            <button type="button" onclick="switchView('beranda')" class="flex items-center gap-2.5 pl-1 pr-2 group text-left">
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
            </button>

            <!-- Center Desktop Navigation Track -->
            <div id="mainNavTrack" data-active-page="<?= e($initialView) ?>" class="nav-track pill-track is-initializing hidden md:inline-flex">
                <div id="mainNavSlider" class="liquid-slider" style="opacity:0;"></div>
                <button type="button" data-view="beranda" onclick="switchView('beranda')"
                    class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading <?= $initialView === 'beranda' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                    Beranda
                </button>
                <button type="button" data-view="katalog" onclick="switchView('katalog')"
                    class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading <?= $initialView === 'katalog' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                    Katalog
                </button>
                <button type="button" data-view="panduan" onclick="switchView('panduan')"
                    class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading <?= $initialView === 'panduan' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                    Panduan & Biaya
                </button>
                <button type="button" data-view="rescue" onclick="switchView('rescue')"
                    class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading <?= $initialView === 'rescue' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                    Lapor Rescue
                </button>
            </div>

            <!-- Right Actions: Admin + Theme Toggle -->
            <div class="flex items-center gap-2">
                <a href="<?= e($adminUrl) ?>"
                    class="btn-press relative glass-input px-3.5 sm:px-4 py-2 rounded-full text-xs font-heading font-bold text-main hover:border-[#E58D54] flex items-center gap-2">
                    <svg class="w-3.5 h-3.5 text-accent" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                    <span class="hidden sm:inline"><?= is_admin_logged_in() ? 'Dashboard Admin' : 'Admin' ?></span>
                    <span class="sm:hidden">Admin</span>
                    <?php if ($pendingCount > 0): ?>
                        <span class="absolute -top-1.5 -right-1 w-5 h-5 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center shadow tabular-nums">
                            <?= $pendingCount ?>
                        </span>
                    <?php endif; ?>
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

        <!-- Mobile Quick Nav -->
        <div class="md:hidden mt-2 flex justify-center pointer-events-auto">
            <div class="liquid-glass rounded-full p-1 inline-flex items-center gap-1">
                <button type="button" data-mobile-view="beranda" onclick="switchView('beranda')"
                    class="mobile-nav-btn px-3 py-1.5 rounded-full text-xs font-heading <?= $initialView === 'beranda' ? 'font-bold bg-accent text-white' : 'font-semibold text-muted' ?>">Beranda</button>
                <button type="button" data-mobile-view="katalog" onclick="switchView('katalog')"
                    class="mobile-nav-btn px-3 py-1.5 rounded-full text-xs font-heading <?= $initialView === 'katalog' ? 'font-bold bg-accent text-white' : 'font-semibold text-muted' ?>">Katalog</button>
                <button type="button" data-mobile-view="panduan" onclick="switchView('panduan')"
                    class="mobile-nav-btn px-3 py-1.5 rounded-full text-xs font-heading <?= $initialView === 'panduan' ? 'font-bold bg-accent text-white' : 'font-semibold text-muted' ?>">Panduan</button>
                <button type="button" data-mobile-view="rescue" onclick="switchView('rescue')"
                    class="mobile-nav-btn px-3 py-1.5 rounded-full text-xs font-heading <?= $initialView === 'rescue' ? 'font-bold bg-accent text-white' : 'font-semibold text-muted' ?>">Rescue</button>
            </div>
        </div>
    </header>

    <!-- ==========================================
         MAIN CONTENT VIEWS
         ========================================== -->
    <main class="flex-1 page-enter">

        <!-- ======================================
             VIEW 0: BERANDA
             ====================================== -->
        <div id="view-beranda" class="view-panel <?= $initialView !== 'beranda' ? 'hidden-view' : '' ?>">
            <!-- Hero Section + Quick Search Bar -->
            <div class="pt-24 sm:pt-28 pb-6 sm:pb-8 px-4 sm:px-6 lg:px-8">
                <section class="relative w-full">
                    <div class="max-w-[1380px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
                        <!-- Left: Headline & CTA -->
                        <div class="lg:col-span-6 space-y-5 pb-3 lg:pb-10">
                            <h1 class="font-heading text-4xl sm:text-5xl lg:text-[3.4rem] font-extrabold tracking-tight leading-[1.12] text-main">
                                Temukan <span class="text-accent">Sahabat Baru</span> di Rumahmu
                            </h1>
                            <p class="text-sm sm:text-base text-muted max-w-xl leading-relaxed">
                                Berikan rumah yang hangat untuk kucing dan anjing yang sehat, terawat, dan siap menemani hari-harimu. Lengkap dengan profil kepribadian, status vaksinasi, dan panduan biaya bulanan.
                            </p>
                            <div class="flex flex-wrap items-center gap-3 pt-1">
                                <button type="button" onclick="switchView('katalog')"
                                    class="btn-press bg-accent text-white font-heading font-bold text-sm px-6 py-3.5 rounded-full shadow-lg shadow-[#D47A42]/25 flex items-center gap-2">
                                    <span>Jelajahi Katalog</span>
                                    <span>→</span>
                                </button>
                                <button type="button" onclick="switchView('panduan')"
                                    class="btn-press liquid-glass text-main hover:text-accent font-heading font-bold text-sm px-6 py-3.5 rounded-full">
                                    Hitung Estimasi Biaya
                                </button>
                            </div>
                        </div>

                        <!-- Right: Interactive Plush Black Crouching Cat ("si Kuro") -->
                        <div class="lg:col-span-6 self-end">
                            <div id="peekingCat" class="peeking-cat-wrap">
                                <svg id="peekingCatSvg" class="peeking-cat-svg" viewBox="0 0 460 250" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi kucing hitam plush yang meringkuk">
                                    <defs>
                                        <radialGradient id="plushBodyGrad" cx="44%" cy="28%" r="72%">
                                            <stop offset="0%" stop-color="#2E2927"/>
                                            <stop offset="56%" stop-color="#171413"/>
                                            <stop offset="100%" stop-color="#0B0909"/>
                                        </radialGradient>
                                        <radialGradient id="plushHeadGrad" cx="48%" cy="30%" r="68%">
                                            <stop offset="0%" stop-color="#36302D"/>
                                            <stop offset="58%" stop-color="#191615"/>
                                            <stop offset="100%" stop-color="#0C0A0A"/>
                                        </radialGradient>
                                        <linearGradient id="earPinkGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#F3A8B0"/>
                                            <stop offset="100%" stop-color="#CC6F7B"/>
                                        </linearGradient>
                                        <radialGradient id="goldenEyeGrad" cx="40%" cy="35%" r="65%">
                                            <stop offset="0%" stop-color="#FFE066"/>
                                            <stop offset="55%" stop-color="#F6B221"/>
                                            <stop offset="100%" stop-color="#D47E0A"/>
                                        </radialGradient>
                                        <linearGradient id="pawGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                                            <stop offset="0%" stop-color="#272220"/>
                                            <stop offset="100%" stop-color="#0D0B0B"/>
                                        </linearGradient>
                                        <clipPath id="clipLeftEye">
                                            <ellipse cx="126" cy="186" rx="21.5" ry="23.5" transform="rotate(-3 126 186)"/>
                                        </clipPath>
                                        <clipPath id="clipRightEye">
                                            <ellipse cx="212" cy="188" rx="22.5" ry="24" transform="rotate(3 212 188)"/>
                                        </clipPath>
                                    </defs>

                                    <ellipse cx="212" cy="242" rx="184" ry="8" fill="#000000" opacity="0.34"/>

                                    <g id="catTailGroup">
                                        <path d="M352 218 C394 214, 422 184, 430 148 C435 128, 409 121, 400 140 C390 163, 375 184, 344 192 Z" fill="url(#plushBodyGrad)"/>
                                    </g>

                                    <g id="catBodyGroup">
                                        <path d="M104 238 C104 118, 170 62, 248 64 C324 66, 370 128, 374 238 Z" fill="url(#plushBodyGrad)"/>
                                        <path d="M174 86 C216 68, 272 72, 312 102" stroke="#FFFFFF" stroke-opacity="0.06" stroke-width="10" stroke-linecap="round"/>
                                    </g>

                                    <g id="catHeadGroup">
                                        <g id="catEarLeft">
                                            <path d="M74 148 C62 98, 65 56, 82 52 C104 46, 138 82, 152 108 Z" fill="url(#plushHeadGrad)"/>
                                            <path d="M84 136 C75 100, 77 72, 88 68 C102 64, 125 89, 136 110 Z" fill="url(#earPinkGrad)"/>
                                        </g>

                                        <g id="catEarRight">
                                            <path d="M196 110 C216 82, 250 52, 270 58 C286 64, 286 112, 270 156 Z" fill="url(#plushHeadGrad)"/>
                                            <path d="M210 112 C226 90, 250 72, 262 77 C272 82, 271 114, 259 142 Z" fill="url(#earPinkGrad)"/>
                                        </g>

                                        <path d="M58 194 C58 128, 108 94, 170 96 C236 98, 282 136, 282 198 C282 230, 246 242, 170 242 C96 242, 58 230, 58 194 Z" fill="url(#plushHeadGrad)"/>

                                        <g class="cat-eyes-open">
                                            <g class="cat-eye-blink">
                                                <ellipse cx="126" cy="186" rx="22" ry="24" transform="rotate(-3 126 186)" fill="url(#goldenEyeGrad)"/>
                                                <g clip-path="url(#clipLeftEye)">
                                                    <g id="catPupilLeft">
                                                        <ellipse cx="126" cy="186" rx="11.5" ry="16" fill="#0B0A0A"/>
                                                        <circle cx="119" cy="177" r="5.4" fill="#FFFFFF" opacity="0.94"/>
                                                        <circle cx="132" cy="195" r="2.3" fill="#FFFFFF" opacity="0.7"/>
                                                    </g>
                                                </g>
                                            </g>

                                            <g class="cat-eye-blink">
                                                <ellipse cx="212" cy="188" rx="23" ry="24.5" transform="rotate(3 212 188)" fill="url(#goldenEyeGrad)"/>
                                                <g clip-path="url(#clipRightEye)">
                                                    <g id="catPupilRight">
                                                        <ellipse cx="212" cy="188" rx="12" ry="16.5" fill="#0B0A0A"/>
                                                        <circle cx="205" cy="179" r="5.6" fill="#FFFFFF" opacity="0.94"/>
                                                        <circle cx="219" cy="197" r="2.4" fill="#FFFFFF" opacity="0.7"/>
                                                    </g>
                                                </g>
                                            </g>
                                        </g>

                                        <g class="cat-eyes-happy">
                                            <path d="M104 188 Q126 168 148 188" stroke="#F6B221" stroke-width="6.5" stroke-linecap="round" fill="none"/>
                                            <path d="M190 190 Q212 170 234 190" stroke="#F6B221" stroke-width="6.5" stroke-linecap="round" fill="none"/>
                                        </g>

                                        <g stroke="#E8DED6" stroke-opacity="0.45" stroke-width="1.6" stroke-linecap="round">
                                            <path d="M74 202 Q46 196 20 202"/>
                                            <path d="M76 212 Q48 212 22 222"/>
                                            <path d="M238 208 Q272 200 306 206"/>
                                            <path d="M236 218 Q270 216 302 228"/>
                                        </g>
                                    </g>

                                    <g>
                                        <path d="M24 242 C24 214, 48 198, 78 200 C104 202, 118 218, 118 242 Z" fill="url(#pawGrad)"/>
                                        <path d="M48 216 L48 239 M72 214 L72 239 M94 218 L94 239" stroke="#000000" stroke-opacity="0.45" stroke-width="2.6" stroke-linecap="round"/>
                                    </g>

                                    <g>
                                        <path d="M206 242 C206 214, 234 196, 268 198 C298 200, 316 218, 316 242 Z" fill="url(#pawGrad)"/>
                                        <path d="M234 216 L234 239 M260 214 L260 239 M286 218 L286 239" stroke="#000000" stroke-opacity="0.45" stroke-width="2.6" stroke-linecap="round"/>
                                    </g>
                                </svg>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Quick Search Bar -->
                <section class="relative z-30 w-full">
                    <div class="max-w-[1380px] mx-auto liquid-glass rounded-3xl sm:rounded-full p-2.5 sm:p-3">
                        <form onsubmit="handleHeroSearch(event)" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                            <div class="relative flex-1">
                                <svg class="w-4 h-4 text-muted absolute left-5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7"/>
                                    <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                </svg>
                                <input id="heroSearchInput" type="text"
                                    placeholder="Cari nama anabul, ras, atau sifat (misal: Mochi, Kalem, CocokDiKos)..."
                                    class="glass-input w-full pl-12 pr-5 py-3.5 rounded-full text-xs sm:text-sm placeholder:text-muted">
                            </div>
                            <button type="submit"
                                class="btn-press bg-accent text-white font-heading font-bold text-xs sm:text-sm px-7 py-3.5 rounded-full shadow-lg shadow-[#D47A42]/25 flex items-center justify-center gap-2 shrink-0">
                                <span>Cari Anabul</span>
                                <span>→</span>
                            </button>
                        </form>
                    </div>
                </section>
            </div>

            <!-- Highlight Preview: 3 Anabul Pilihan -->
            <section class="pt-6 pb-10 px-4 sm:px-6 lg:px-8">
                <div class="max-w-[1380px] mx-auto">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                        <div>
                            <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main">Anabul Siap Adopsi</h2>
                            <p class="text-sm text-muted mt-1">Kenalan dengan beberapa sahabat yang sedang menunggu rumah baru.</p>
                        </div>
                        <button type="button" onclick="switchView('katalog')" class="btn-press self-start sm:self-auto text-xs sm:text-sm font-heading font-bold text-accent hover:underline flex items-center gap-1.5">
                            <span>Lihat Semua Katalog</span>
                            <span>→</span>
                        </button>
                    </div>
                    <div id="homePreviewGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"></div>
                </div>
            </section>

            <!-- Quiz "Jodoh Anabul" -->
            <section class="pt-6 pb-8 px-4 sm:px-6 lg:px-8">
                <div class="max-w-[1380px] mx-auto">
                    <div class="relative overflow-hidden liquid-glass rounded-[32px] p-6 sm:p-8 lg:p-10">
                        <div class="pointer-events-none absolute -top-24 -left-24 w-72 h-72 rounded-full opacity-15 blur-3xl" style="background: radial-gradient(circle, #E58D54 0%, transparent 70%);"></div>

                        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                            <div class="lg:col-span-6 space-y-6">
                                <div class="space-y-2">
                                    <span class="inline-flex items-center gap-2 text-[11px] font-heading font-bold uppercase tracking-widest text-accent">
                                        <span class="w-2 h-2 rounded-full bg-accent"></span>
                                        <span>Quiz Jodoh Anabul • 3 Klik</span>
                                    </span>
                                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main leading-tight">
                                        Bingung pilih? Temukan anabul yang paling klop buatmu.
                                    </h2>
                                    <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                        Sesuaikan 3 preferensi di bawah, sistem langsung mencocokkan dengan profil anabul yang tersedia di katalog.
                                    </p>
                                </div>

                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-[11px] font-heading font-bold uppercase tracking-wider text-muted mb-2">1. Pilih Jenis</label>
                                        <div id="quizSpeciesTrack" class="pill-track is-initializing !grid grid-cols-3 w-full">
                                            <div id="quizSpeciesSlider" class="liquid-slider" style="opacity:0;"></div>
                                            <button type="button" data-qspecies="all" onclick="setQuizOption('species', 'all')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-bold text-white">Bebas</button>
                                            <button type="button" data-qspecies="Kucing" onclick="setQuizOption('species', 'Kucing')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Kucing</button>
                                            <button type="button" data-qspecies="Anjing" onclick="setQuizOption('species', 'Anjing')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Anjing</button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-heading font-bold uppercase tracking-wider text-muted mb-2">2. Hunianmu Saat Ini</label>
                                        <div id="quizHomeTrack" class="pill-track is-initializing !grid grid-cols-3 w-full">
                                            <div id="quizHomeSlider" class="liquid-slider" style="opacity:0;"></div>
                                            <button type="button" data-qhome="kos" onclick="setQuizOption('home', 'kos')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-bold text-white">Kos / Apt</button>
                                            <button type="button" data-qhome="rumah" onclick="setQuizOption('home', 'rumah')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Rumah</button>
                                            <button type="button" data-qhome="halaman" onclick="setQuizOption('home', 'halaman')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Ada Halaman</button>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-heading font-bold uppercase tracking-wider text-muted mb-2">3. Karakter yang Dicari</label>
                                        <div id="quizVibeTrack" class="pill-track is-initializing !grid grid-cols-3 w-full">
                                            <div id="quizVibeSlider" class="liquid-slider" style="opacity:0;"></div>
                                            <button type="button" data-qvibe="kalem" onclick="setQuizOption('vibe', 'kalem')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-bold text-white">Kalem & Manja</button>
                                            <button type="button" data-qvibe="aktif" onclick="setQuizOption('vibe', 'aktif')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Aktif & Ceria</button>
                                            <button type="button" data-qvibe="pemula" onclick="setQuizOption('vibe', 'pemula')" class="pill-tab-btn py-2.5 px-2 text-xs font-heading font-semibold text-muted hover:text-main">Ramah Pemula</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="lg:col-span-6">
                                <div id="quizResultCard" class="quiz-result-swap glass-input rounded-[26px] p-5 sm:p-6"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4 Langkah Mudah Adopsi (Winding Roadmap) -->
            <section class="pt-12 pb-12 px-4 sm:px-6 lg:px-8">
                <div class="max-w-[1380px] mx-auto">
                    <div class="text-center max-w-2xl mx-auto mb-14">
                        <h2 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                            4 Langkah Mudah Adopsi
                        </h2>
                        <p class="text-sm sm:text-base text-muted mt-3">
                            Alur sederhana dan transparan untuk memastikan setiap anabul mendapat rumah terbaik.
                        </p>
                    </div>

                    <!-- Desktop Winding Path Roadmap -->
                    <div class="hidden lg:block relative pt-4 pb-6">
                        <div class="grid grid-cols-4 gap-6 mb-6">
                            <div data-step="1" class="roadmap-card liquid-glass rounded-3xl p-5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-heading text-xs font-extrabold tracking-wider text-accent">STEP 01</span>
                                    <div class="w-9 h-9 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 10L4 4l5 3a7 7 0 016 0l5-3-1 6a7 7 0 11-14 0z"/>
                                            <circle cx="9.5" cy="13" r="0.8" fill="currentColor"/>
                                            <circle cx="14.5" cy="13" r="0.8" fill="currentColor"/>
                                        </svg>
                                    </div>
                                </div>
                                <h3 class="font-heading font-bold text-base text-main">Pilih Anabul</h3>
                                <p class="text-xs text-muted leading-relaxed">Cek profil kepribadian, umur, dan status kesehatan yang paling cocok dengan gaya hidupmu.</p>
                            </div>
                            <div></div>
                            <div data-step="3" class="roadmap-card liquid-glass rounded-3xl p-5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-heading text-xs font-extrabold tracking-wider text-accent">STEP 03</span>
                                    <div class="w-9 h-9 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/>
                                            <path d="M12 12.5s-2.5-1.5-2.5-3.2a1.5 1.5 0 012.5-1.1 1.5 1.5 0 012.5 1.1c0 1.7-2.5 3.2-2.5 3.2z"/>
                                        </svg>
                                    </div>
                                </div>
                                <h3 class="font-heading font-bold text-base text-main">Verifikasi Tim</h3>
                                <p class="text-xs text-muted leading-relaxed">Relawan kami menghubungi via WhatsApp dalam 1×24 jam untuk sesi kenalan singkat.</p>
                            </div>
                            <div></div>
                        </div>

                        <div class="relative h-32 w-full">
                            <svg class="w-full h-full overflow-visible" viewBox="0 0 1000 100" preserveAspectRatio="none" aria-hidden="true">
                                <path d="M 40 26 L 125 26 C 250 26, 250 74, 375 74 C 500 74, 500 26, 625 26 C 750 26, 750 74, 875 74 L 960 74"
                                    fill="none" stroke="var(--roadmap-track)" stroke-width="32" vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M 40 26 L 125 26 C 250 26, 250 74, 375 74 C 500 74, 500 26, 625 26 C 750 26, 750 74, 875 74 L 960 74"
                                    fill="none" stroke="var(--accent)" stroke-opacity="0.55" stroke-width="2.5" vector-effect="non-scaling-stroke" stroke-dasharray="10 14" stroke-linecap="round" class="roadmap-dash"/>
                            </svg>
                            <button type="button" data-node="1" aria-label="Langkah 01: Pilih Anabul" class="roadmap-node absolute left-[12.5%] top-[26%] w-11 h-11 rounded-full liquid-glass-strong border-2 border-[#E58D54] flex items-center justify-center font-heading font-extrabold text-xs text-accent cursor-pointer z-10 tabular-nums">01</button>
                            <button type="button" data-node="2" aria-label="Langkah 02: Isi Form Adopsi" class="roadmap-node absolute left-[37.5%] top-[74%] w-11 h-11 rounded-full liquid-glass-strong border-2 border-[#E58D54] flex items-center justify-center font-heading font-extrabold text-xs text-accent cursor-pointer z-10 tabular-nums">02</button>
                            <button type="button" data-node="3" aria-label="Langkah 03: Verifikasi Tim" class="roadmap-node absolute left-[62.5%] top-[26%] w-11 h-11 rounded-full liquid-glass-strong border-2 border-[#E58D54] flex items-center justify-center font-heading font-extrabold text-xs text-accent cursor-pointer z-10 tabular-nums">03</button>
                            <button type="button" data-node="4" aria-label="Langkah 04: Bawa Pulang" class="roadmap-node absolute left-[87.5%] top-[74%] w-11 h-11 rounded-full liquid-glass-strong border-2 border-[#E58D54] flex items-center justify-center font-heading font-extrabold text-xs text-accent cursor-pointer z-10 tabular-nums">04</button>
                        </div>

                        <div class="grid grid-cols-4 gap-6 mt-6">
                            <div></div>
                            <div data-step="2" class="roadmap-card liquid-glass rounded-3xl p-5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-heading text-xs font-extrabold tracking-wider text-accent">STEP 02</span>
                                    <div class="w-9 h-9 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2"/>
                                            <rect x="9" y="3" width="6" height="4" rx="1"/>
                                            <path d="M9 12h6M9 16h4"/>
                                        </svg>
                                    </div>
                                </div>
                                <h3 class="font-heading font-bold text-base text-main">Isi Form Adopsi</h3>
                                <p class="text-xs text-muted leading-relaxed">Lengkapi data singkat, nomor WhatsApp, dan kesiapan merawat melalui tombol adopsi.</p>
                            </div>
                            <div></div>
                            <div data-step="4" class="roadmap-card liquid-glass rounded-3xl p-5 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="font-heading text-xs font-extrabold tracking-wider text-accent">STEP 04</span>
                                    <div class="w-9 h-9 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1v-9.5z"/>
                                            <path d="M9 21v-6a3 3 0 016 0v6"/>
                                        </svg>
                                    </div>
                                </div>
                                <h3 class="font-heading font-bold text-base text-main">Bawa Pulang</h3>
                                <p class="text-xs text-muted leading-relaxed">Selamat! Sahabat barumu siap pulang bersama buku catatan kesehatan lengkap.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Mobile Vertical Timeline -->
                    <div class="lg:hidden relative pl-8 space-y-5 before:content-[''] before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#E58D54]/30">
                        <div class="relative liquid-glass rounded-2xl p-5">
                            <span class="absolute -left-8 top-5 w-6 h-6 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center">01</span>
                            <h3 class="font-heading font-bold text-sm text-main">Pilih Anabul</h3>
                            <p class="text-xs text-muted mt-1 leading-relaxed">Cek profil kepribadian, umur, dan status kesehatan yang cocok dengan gaya hidupmu.</p>
                        </div>
                        <div class="relative liquid-glass rounded-2xl p-5">
                            <span class="absolute -left-8 top-5 w-6 h-6 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center">02</span>
                            <h3 class="font-heading font-bold text-sm text-main">Isi Form Adopsi</h3>
                            <p class="text-xs text-muted mt-1 leading-relaxed">Lengkapi data singkat, nomor WhatsApp, dan kesiapan merawat melalui tombol adopsi.</p>
                        </div>
                        <div class="relative liquid-glass rounded-2xl p-5">
                            <span class="absolute -left-8 top-5 w-6 h-6 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center">03</span>
                            <h3 class="font-heading font-bold text-sm text-main">Verifikasi Tim</h3>
                            <p class="text-xs text-muted mt-1 leading-relaxed">Relawan kami menghubungi via WhatsApp dalam 1×24 jam untuk sesi kenalan singkat.</p>
                        </div>
                        <div class="relative liquid-glass rounded-2xl p-5">
                            <span class="absolute -left-8 top-5 w-6 h-6 rounded-full bg-accent text-white text-[10px] font-bold flex items-center justify-center">04</span>
                            <h3 class="font-heading font-bold text-sm text-main">Bawa Pulang</h3>
                            <p class="text-xs text-muted mt-1 leading-relaxed">Sahabat barumu siap pulang bersama buku catatan kesehatan lengkap.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Cerita Hangat / Testimoni -->
            <section class="pt-20 sm:pt-28 pb-20 px-4 sm:px-6 lg:px-8">
                <div class="max-w-[1380px] mx-auto">
                    <div class="text-center max-w-2xl mx-auto mb-14 space-y-3">
                        <h2 class="font-heading text-3xl sm:text-4xl lg:text-[2.6rem] font-extrabold tracking-tight leading-tight text-main">
                            Cerita hangat,<br>adopsi lebih tenang.
                        </h2>
                        <div class="inline-flex flex-wrap items-center justify-center gap-2 text-xs sm:text-sm pt-1">
                            <span class="font-heading font-bold text-main">4.9/5</span>
                            <span class="text-accent tracking-widest">★★★★★</span>
                            <span class="font-heading font-bold text-main">PawHome</span>
                            <span class="text-muted">• Berdasarkan 120+ keluarga adopsi</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                        <div class="lg:col-span-3 space-y-5">
                            <div class="text-5xl font-serif leading-none text-accent/55 select-none">“</div>
                            <h3 class="font-heading text-2xl font-bold leading-snug text-main">
                                Kata para<br class="hidden lg:block"> pengadopsi kami
                            </h3>
                            <div class="flex items-center gap-3 pt-2">
                                <button type="button" onclick="scrollTestimonials(-1)" aria-label="Testimoni sebelumnya"
                                    class="btn-press w-9 h-9 rounded-full liquid-glass flex items-center justify-center text-main hover:text-accent">
                                    ←
                                </button>
                                <div class="flex-1 h-1 rounded-full bg-accent-soft overflow-hidden">
                                    <div id="testimonialProgress" class="h-full bg-accent rounded-full transition-all duration-300" style="width: 35%;"></div>
                                </div>
                                <button type="button" onclick="scrollTestimonials(1)" aria-label="Testimoni berikutnya"
                                    class="btn-press w-9 h-9 rounded-full liquid-glass flex items-center justify-center text-main hover:text-accent">
                                    →
                                </button>
                            </div>
                        </div>

                        <div class="lg:col-span-9 min-w-0">
                            <div id="testimonialTrack" data-fade="right" onscroll="updateTestimonialProgress()"
                                class="testimonial-scroll-mask no-scrollbar flex gap-5 overflow-x-auto pb-4 pl-1 pr-12">
                                <article class="shrink-0 w-[290px] sm:w-[320px] flex flex-col">
                                    <div class="speech-bubble-card liquid-glass rounded-3xl p-6 flex-1 flex flex-col justify-between min-h-[200px]">
                                        <p class="text-sm text-main leading-relaxed">
                                            "Dulu Cimol ditemukan kurus dan pemalu di sekitar Banyumanik. Sekarang beratnya naik 1,5 kg dan tiap malam selalu tidur di ujung kasur!"
                                        </p>
                                        <div class="text-accent text-xs tracking-widest pt-5">★★★★★</div>
                                    </div>
                                    <div class="flex items-center gap-3 pt-5 pl-3">
                                        <img src="https://images.unsplash.com/photo-1514888286974-6c03e2ca1dba?auto=format&fit=crop&w=160&q=80"
                                            onerror="this.src='https://placehold.co/96x96/D47A42/FFFFFF?text=Cimol'"
                                            alt="Cimol" class="w-11 h-11 rounded-full object-cover border-2 border-[#E58D54]/50">
                                        <div>
                                            <p class="font-heading font-bold text-sm text-main">Nadia & Keluarga</p>
                                            <p class="text-xs text-muted">Adopsi Cimol • Semarang Selatan</p>
                                        </div>
                                    </div>
                                </article>

                                <article class="shrink-0 w-[290px] sm:w-[320px] flex flex-col">
                                    <div class="speech-bubble-card liquid-glass rounded-3xl p-6 flex-1 flex flex-col justify-between min-h-[200px]">
                                        <p class="text-sm text-main leading-relaxed">
                                            "Proses adopsi di PawHome transparan banget. Info vaksinnya jelas, dan Bruno langsung akrab sama adikku sejak hari pertama pulang."
                                        </p>
                                        <div class="text-accent text-xs tracking-widest pt-5">★★★★★</div>
                                    </div>
                                    <div class="flex items-center gap-3 pt-5 pl-3">
                                        <img src="https://images.unsplash.com/photo-1543466835-00a7907e9de1?auto=format&fit=crop&w=160&q=80"
                                            onerror="this.src='https://placehold.co/96x96/D47A42/FFFFFF?text=Bruno'"
                                            alt="Bruno" class="w-11 h-11 rounded-full object-cover border-2 border-[#E58D54]/50">
                                        <div>
                                            <p class="font-heading font-bold text-sm text-main">Dimas Pratama</p>
                                            <p class="text-xs text-muted">Adopsi Bruno • Tembalang</p>
                                        </div>
                                    </div>
                                </article>

                                <article class="shrink-0 w-[290px] sm:w-[320px] flex flex-col">
                                    <div class="speech-bubble-card liquid-glass rounded-3xl p-6 flex-1 flex flex-col justify-between min-h-[200px]">
                                        <p class="text-sm text-main leading-relaxed">
                                            "Kalkulator biayanya ngebantu banget buat ngatur budget mahasiswa. Nori beneran kalem dan jadi penyemangat tiap ngerjain tugas kuliah."
                                        </p>
                                        <div class="text-accent text-xs tracking-widest pt-5">★★★★★</div>
                                    </div>
                                    <div class="flex items-center gap-3 pt-5 pl-3">
                                        <img src="https://images.unsplash.com/photo-1573865526739-10659fec78a5?auto=format&fit=crop&w=160&q=80"
                                            onerror="this.src='https://placehold.co/96x96/D47A42/FFFFFF?text=Nori'"
                                            alt="Nori" class="w-11 h-11 rounded-full object-cover border-2 border-[#E58D54]/50">
                                        <div>
                                            <p class="font-heading font-bold text-sm text-main">Alya Putri</p>
                                            <p class="text-xs text-muted">Adopsi Nori • Pedurungan</p>
                                        </div>
                                    </div>
                                </article>

                                <article class="shrink-0 w-[290px] sm:w-[320px] flex flex-col">
                                    <div class="speech-bubble-card liquid-glass rounded-3xl p-6 flex-1 flex flex-col justify-between min-h-[200px]">
                                        <p class="text-sm text-main leading-relaxed">
                                            "Tim relawannya ramah dan sabar banget kasih panduan adaptasi minggu pertama. Sekarang Kopi jadi sahabat lari pagi tiap akhir pekan!"
                                        </p>
                                        <div class="text-accent text-xs tracking-widest pt-5">★★★★★</div>
                                    </div>
                                    <div class="flex items-center gap-3 pt-5 pl-3">
                                        <img src="https://images.unsplash.com/photo-1587300003388-59208cc962cb?auto=format&fit=crop&w=160&q=80"
                                            onerror="this.src='https://placehold.co/96x96/D47A42/FFFFFF?text=Kopi'"
                                            alt="Kopi" class="w-11 h-11 rounded-full object-cover border-2 border-[#E58D54]/50">
                                        <div>
                                            <p class="font-heading font-bold text-sm text-main">Raka Mahendra</p>
                                            <p class="text-xs text-muted">Adopsi Kopi • Candisari</p>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Banner: Belum Bisa Adopsi? Tetap Bisa Bantu -->
            <section class="pt-4 pb-16 px-4 sm:px-6 lg:px-8">
                <div class="max-w-[1380px] mx-auto">
                    <div class="relative overflow-hidden liquid-glass rounded-[32px] p-7 sm:p-10 lg:p-12">
                        <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full opacity-25 blur-3xl" style="background: radial-gradient(circle, #E58D54 0%, transparent 70%);"></div>
                        <div class="pointer-events-none absolute -bottom-28 -left-20 w-64 h-64 rounded-full opacity-15 blur-3xl" style="background: radial-gradient(circle, #D47A42 0%, transparent 70%);"></div>

                        <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                            <div class="lg:col-span-7 space-y-4">
                                <h2 class="font-heading text-2xl sm:text-3xl lg:text-[2.3rem] font-extrabold tracking-tight leading-tight text-main">
                                    Belum bisa adopsi? <span class="text-accent">Tetap bisa ikut bantu.</span>
                                </h2>
                                <p class="text-sm sm:text-base text-muted max-w-xl leading-relaxed">
                                    Tidak semua orang punya ruang atau waktu untuk memelihara jangka panjang. Kamu tetap bisa menyelamatkan anabul lewat laporan rescue cepat atau menjadi rumah singgah sementara selama masa pemulihan.
                                </p>
                                <div class="flex flex-wrap items-center gap-3 pt-2">
                                    <button type="button" onclick="switchView('rescue')"
                                        class="btn-press bg-accent text-white font-heading font-bold text-xs sm:text-sm px-6 py-3.5 rounded-full shadow-lg shadow-[#D47A42]/25 inline-flex items-center gap-2">
                                        <span>Lapor Rescue</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                        </svg>
                                    </button>
                                    <button type="button" onclick="openFosterModal()"
                                        class="btn-press glass-input text-main hover:text-accent hover:border-[#E58D54] font-heading font-bold text-xs sm:text-sm px-6 py-3.5 rounded-full inline-flex items-center gap-2">
                                        <span>Info Jadi Foster</span>
                                    </button>
                                </div>
                            </div>

                            <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3.5">
                                <button type="button" onclick="switchView('rescue')"
                                    class="help-way-card glass-input rounded-2xl p-4 sm:p-5 text-left flex items-start gap-4 cursor-pointer">
                                    <div class="w-11 h-11 rounded-2xl bg-accent-soft text-accent flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6.5-5.6-6.5-10.5a6.5 6.5 0 1113 0C18.5 15.4 12 21 12 21z"/>
                                            <circle cx="12" cy="10.5" r="2.2"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-heading font-bold text-sm text-main">Laporan Rescue Cepat</p>
                                        <p class="text-xs text-muted mt-1 leading-relaxed">Kirim titik lokasi anabul luka atau terlantar di sekitar Semarang agar relawan segera bergerak.</p>
                                    </div>
                                </button>

                                <button type="button" onclick="openFosterModal()"
                                    class="help-way-card glass-input rounded-2xl p-4 sm:p-5 text-left flex items-start gap-4 cursor-pointer">
                                    <div class="w-11 h-11 rounded-2xl bg-accent-soft text-accent flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1v-9.5z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5s-3-1.9-3-4a1.7 1.7 0 013-1.1 1.7 1.7 0 013 1.1c0 2.1-3 4-3 4z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-heading font-bold text-sm text-main">Rumah Singgah (Foster)</p>
                                        <p class="text-xs text-muted mt-1 leading-relaxed">Titip rawat 1–3 minggu hingga siap diadopsi. Kebutuhan pakan & obat dasar dibantu tim.</p>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ======================================
             VIEW 1: KATALOG ANABUL
             ====================================== -->
        <div id="view-katalog" class="view-panel <?= $initialView !== 'katalog' ? 'hidden-view' : '' ?> pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8">
            <div class="max-w-[1380px] mx-auto space-y-8">
                <div class="text-center max-w-2xl mx-auto space-y-2.5">
                    <h2 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                        Katalog Anabul
                    </h2>
                    <p class="text-sm sm:text-base text-muted">
                        Cari berdasarkan nama, ras, atau sifat untuk menemukan teman yang paling cocok dengan gaya hidupmu.
                    </p>
                </div>

                <!-- Search & Filter Dropdown Bar -->
                <section class="relative z-30">
                    <div class="liquid-glass rounded-3xl sm:rounded-full p-2.5 sm:p-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <div class="relative flex-1">
                            <svg class="w-4 h-4 text-muted absolute left-5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/>
                                <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                            </svg>
                            <input id="searchInput" type="text" oninput="renderPets()"
                                placeholder="Cari nama, ras, atau sifat (misal: Mochi, Calico, Manja, CocokDiKos)..."
                                class="glass-input w-full pl-12 pr-5 py-3.5 rounded-full text-xs sm:text-sm placeholder:text-muted">
                        </div>

                        <div id="filterDropdownWrap" class="filter-dropdown-wrap relative shrink-0 w-full sm:w-52">
                            <button type="button" id="filterDropdownBtn" onclick="toggleFilterDropdown(event)"
                                aria-haspopup="listbox" aria-expanded="false"
                                class="btn-press glass-input w-full px-5 py-3.5 rounded-full text-xs sm:text-sm font-heading font-semibold flex items-center justify-between gap-3 cursor-pointer">
                                <span class="flex items-center gap-2 text-main">
                                    <svg class="w-4 h-4 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18M6 12h12m-9 7h6"/>
                                    </svg>
                                    <span id="filterDropdownLabel">Semua</span>
                                </span>
                                <svg class="filter-dropdown-chevron w-4 h-4 text-muted shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                </svg>
                            </button>

                            <div id="filterDropdownMenu" role="listbox"
                                class="filter-dropdown-menu liquid-glass-strong absolute left-0 right-0 top-full mt-2 w-full rounded-2xl p-1.5 z-50 shadow-2xl space-y-0.5">
                                <button type="button" data-filter="all" onclick="selectFilter('all', 'Semua')"
                                    class="filter-opt w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading font-bold bg-accent text-white flex items-center justify-between">
                                    <span>Semua</span>
                                </button>
                                <button type="button" data-filter="Kucing" onclick="selectFilter('Kucing', 'Kucing')"
                                    class="filter-opt w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading font-semibold text-main hover:bg-accent-soft flex items-center justify-between">
                                    <span>Kucing</span>
                                </button>
                                <button type="button" data-filter="Anjing" onclick="selectFilter('Anjing', 'Anjing')"
                                    class="filter-opt w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading font-semibold text-main hover:bg-accent-soft flex items-center justify-between">
                                    <span>Anjing</span>
                                </button>
                                <button type="button" data-filter="vaksin" onclick="selectFilter('vaksin', 'Sudah Vaksin')"
                                    class="filter-opt w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading font-semibold text-main hover:bg-accent-soft flex items-center justify-between">
                                    <span>Sudah Vaksin</span>
                                </button>
                                <button type="button" data-filter="favorit" onclick="selectFilter('favorit', 'Favorit')"
                                    class="filter-opt w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading font-semibold text-main hover:bg-accent-soft flex items-center justify-between">
                                    <span>Favorit</span>
                                    <span id="favCountBadge" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-accent-soft text-accent">0</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Pet Catalog Grid -->
                <div id="petGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6"></div>

                <!-- Empty State -->
                <div id="emptyState" class="hidden liquid-glass rounded-3xl p-12 text-center space-y-3">
                    <p class="font-heading font-bold text-lg text-main">Belum ada anabul yang cocok dengan pencarianmu</p>
                    <p class="text-sm text-muted">Coba ganti kata kunci atau tampilkan semua hewan yang tersedia.</p>
                    <button type="button" onclick="resetFilters()" class="btn-press mt-2 bg-accent text-white font-heading font-bold text-xs px-5 py-2.5 rounded-full">
                        Tampilkan Semua
                    </button>
                </div>
            </div>
        </div>

        <!-- ======================================
             VIEW 2: PANDUAN & ESTIMASI BIAYA (INSTAN)
             ====================================== -->
        <div id="view-panduan" class="view-panel <?= $initialView !== 'panduan' ? 'hidden-view' : '' ?> pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8">
            <div class="max-w-[1380px] mx-auto space-y-16 lg:space-y-20">
                <!-- 1. Kalkulator Estimasi Biaya Bulanan -->
                <section class="space-y-10">
                    <div class="text-center max-w-2xl mx-auto space-y-3">
                        <h2 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                            Kalkulator Estimasi Biaya Bulanan
                        </h2>
                        <p class="text-sm sm:text-base text-muted">
                            Rencanakan anggaran perawatan anabul sejak awal agar mereka selalu sehat, kenyang, dan bahagia.
                        </p>
                    </div>

                    <div class="liquid-glass rounded-3xl p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                        <div class="lg:col-span-7 space-y-6">
                            <div>
                                <label class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-2.5">Jenis Hewan</label>
                                <div id="calcSpeciesTrack" class="pill-track is-initializing">
                                    <div id="calcSpeciesSlider" class="liquid-slider" style="opacity:0;"></div>
                                    <button type="button" data-species="Kucing" onclick="setCalcSpecies('Kucing')" class="pill-tab-btn px-6 py-2 text-xs sm:text-sm font-heading font-bold text-white">Kucing</button>
                                    <button type="button" data-species="Anjing" onclick="setCalcSpecies('Anjing')" class="pill-tab-btn px-6 py-2 text-xs sm:text-sm font-heading font-semibold text-muted">Anjing</button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-2.5">Kualitas Pakan</label>
                                <div id="calcTierTrack" class="pill-track is-initializing !grid grid-cols-3 w-full">
                                    <div id="calcTierSlider" class="liquid-slider" style="opacity:0;"></div>
                                    <button type="button" data-tier="ekonomis" onclick="setCalcTier('ekonomis')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Ekonomis</button>
                                    <button type="button" data-tier="menengah" onclick="setCalcTier('menengah')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-bold text-white">Menengah</button>
                                    <button type="button" data-tier="premium" onclick="setCalcTier('premium')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Premium</button>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center text-xs font-heading font-bold mb-2">
                                    <span class="uppercase tracking-wider text-muted">Grooming / Mandi di Petshop</span>
                                    <span id="groomLabel" class="px-2.5 py-1 rounded-full bg-accent-soft text-accent transition-all duration-300 tabular-nums">1× / bulan</span>
                                </div>
                                <div id="groomSliderWrap" class="groom-slider-wrap">
                                    <div class="groom-slider-track">
                                        <div id="groomSliderFill" class="groom-slider-fill" style="width: 33.33%;"></div>
                                        <div id="groomSliderThumb" class="groom-slider-thumb" style="left: 33.33%;"></div>
                                    </div>
                                    <input id="groomRange" type="range" min="0" max="3" step="1" value="1"
                                        oninput="renderCalculator()"
                                        onpointerdown="document.getElementById('groomSliderWrap').classList.add('is-dragging')"
                                        onpointerup="document.getElementById('groomSliderWrap').classList.remove('is-dragging')"
                                        onpointercancel="document.getElementById('groomSliderWrap').classList.remove('is-dragging')"
                                        class="groom-slider-native" aria-label="Frekuensi Grooming per Bulan">
                                </div>
                                <div class="flex items-center justify-between mt-1.5 text-[11px] font-heading font-semibold text-muted">
                                    <button type="button" data-groom-step="0" onclick="setGroomStep(0)" class="groom-step-btn hover:text-main">Mandiri</button>
                                    <button type="button" data-groom-step="1" onclick="setGroomStep(1)" class="groom-step-btn text-accent font-bold">1× / bln</button>
                                    <button type="button" data-groom-step="2" onclick="setGroomStep(2)" class="groom-step-btn hover:text-main">2× / bln</button>
                                    <button type="button" data-groom-step="3" onclick="setGroomStep(3)" class="groom-step-btn hover:text-main">3× / bln</button>
                                </div>
                            </div>

                            <label class="flex items-center justify-between gap-4 glass-input p-4 rounded-2xl cursor-pointer">
                                <div>
                                    <p class="font-heading font-bold text-sm text-main">Tabungan Kesehatan & Vaksin</p>
                                    <p class="text-xs text-muted">Disarankan Rp 75.000/bulan untuk dana darurat dokter hewan.</p>
                                </div>
                                <input id="vetFundCheck" type="checkbox" checked onchange="renderCalculator()" class="w-5 h-5 accent-[#E58D54] rounded cursor-pointer shrink-0">
                            </label>
                        </div>

                        <div class="lg:col-span-5 glass-input rounded-3xl p-6 sm:p-7 space-y-5 lg:sticky lg:top-28">
                            <div class="space-y-1.5 pb-4 border-b border-[var(--glass-border-subtle)]">
                                <p class="text-[11px] font-heading font-bold uppercase tracking-widest text-muted">Estimasi Total / Bulan</p>
                                <p id="calcTotalMonth" class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-accent tabular-nums">Rp 385.000</p>
                                <p id="calcTotalYear" class="text-xs text-muted tabular-nums">≈ Rp 4.620.000 / tahun</p>
                            </div>

                            <div class="space-y-3 text-xs sm:text-sm">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted">Pakan Bulanan</span>
                                    <span id="breakFood" class="font-heading font-bold text-main tabular-nums">Rp 180.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span id="breakSupplyLabel" class="text-muted">Pasir & Kebersihan</span>
                                    <span id="breakSupply" class="font-heading font-bold text-main tabular-nums">Rp 70.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted">Grooming / Mandi</span>
                                    <span id="breakGroom" class="font-heading font-bold text-main tabular-nums">Rp 60.000</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted">Dana Kesehatan</span>
                                    <span id="breakVet" class="font-heading font-bold text-main tabular-nums">Rp 75.000</span>
                                </div>
                            </div>

                            <p class="text-[11px] text-muted leading-relaxed pt-1">
                                Angka di atas merupakan perkiraan rata-rata di wilayah Semarang. Biaya dapat berbeda sesuai kebutuhan dan ukuran anabul.
                            </p>

                            <button type="button" onclick="switchView('katalog')"
                                class="btn-press w-full bg-accent text-white font-heading font-bold text-xs sm:text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25 flex items-center justify-center gap-2">
                                <span>Pilih Anabul di Katalog</span>
                                <span>→</span>
                            </button>
                        </div>
                    </div>
                </section>

                <!-- 2. Bekal Minggu Pertama -->
                <section class="space-y-6">
                    <div>
                        <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main">Bekal Minggu Pertama</h2>
                        <p class="text-sm text-muted mt-1">Tiga hal sederhana agar anabul cepat merasa aman di rumah barunya.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <article class="liquid-glass rounded-3xl p-6 space-y-3">
                            <div class="w-10 h-10 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1H4a1 1 0 01-1-1v-9.5z"/>
                                </svg>
                            </div>
                            <h3 class="font-heading font-bold text-base text-main">Siapkan Sudut Tenang</h3>
                            <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                Berikan ruang khusus yang tidak bising lengkap dengan alas tidur, wadah makan–minum, serta litter box terpisah agar anabul tidak stres.
                            </p>
                        </article>

                        <article class="liquid-glass rounded-3xl p-6 space-y-3">
                            <div class="w-10 h-10 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                </svg>
                            </div>
                            <h3 class="font-heading font-bold text-base text-main">Transisi Pakan Bertahap</h3>
                            <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                Jika ingin mengganti merek pakan, campurkan pakan lama dan baru perlahan selama 5–7 hari supaya pencernaan anabul tetap sehat.
                            </p>
                        </article>

                        <article class="liquid-glass rounded-3xl p-6 space-y-3">
                            <div class="w-10 h-10 rounded-2xl bg-accent-soft text-accent flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                </svg>
                            </div>
                            <h3 class="font-heading font-bold text-base text-main">Jadwalkan Cek Kesehatan</h3>
                            <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                Catat jadwal vaksin lanjutan, obat cacing rutin tiap 3 bulan, dan steril di klinik hewan terdekat demi kesehatan jangka panjang.
                            </p>
                        </article>
                    </div>
                </section>

                <!-- 3. FAQ Accordion (Exclusive Auto-Close) -->
                <section class="pt-4 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                    <div class="lg:col-span-4 space-y-3 text-center lg:text-left lg:sticky lg:top-28">
                        <h2 class="font-heading text-2xl sm:text-3xl lg:text-[2.1rem] font-extrabold tracking-tight leading-tight text-main">
                            Masih Ada yang<br class="hidden lg:block"> Bikin Penasaran?
                        </h2>
                        <p class="text-sm text-muted leading-relaxed max-w-md mx-auto lg:mx-0">
                            Jawaban singkat seputar biaya adopsi, aturan tinggal di kos, vaksinasi, dan alur verifikasi relawan PawHome.
                        </p>
                    </div>

                    <div id="faqList" class="lg:col-span-8 liquid-glass rounded-[28px] overflow-hidden">
                        <div class="faq-item">
                            <button type="button" onclick="toggleFaq(this)" aria-expanded="false" aria-controls="faq-ans-1"
                                class="w-full px-5 sm:px-7 py-5 text-left flex items-center gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#E58D54]/60">
                                <span class="faq-index w-7 shrink-0 font-heading text-xs font-extrabold tracking-wider text-muted tabular-nums">01</span>
                                <span class="flex-1 font-heading font-bold text-sm sm:text-[15px] text-main leading-snug">Apakah adopsi hewan di PawHome dikenakan biaya?</span>
                                <span class="faq-icon-wrap w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                                    <svg class="faq-chevron w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                    </svg>
                                </span>
                            </button>
                            <div id="faq-ans-1" class="faq-answer-grid">
                                <div class="faq-answer-inner">
                                    <div class="px-5 sm:pl-[4.5rem] sm:pr-7 pb-5 sm:pb-6 text-xs sm:text-sm text-muted leading-relaxed">
                                        Adopsi di PawHome tidak dipungut biaya pembelian (gratis). Pengadopsi hanya berkomitmen menyiapkan kebutuhan perawatan harian, vaksin lanjutan, dan lingkungan yang aman.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button type="button" onclick="toggleFaq(this)" aria-expanded="false" aria-controls="faq-ans-2"
                                class="w-full px-5 sm:px-7 py-5 text-left flex items-center gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#E58D54]/60">
                                <span class="faq-index w-7 shrink-0 font-heading text-xs font-extrabold tracking-wider text-muted tabular-nums">02</span>
                                <span class="flex-1 font-heading font-bold text-sm sm:text-[15px] text-main leading-snug">Apakah mahasiswa yang tinggal di kos boleh mengadopsi?</span>
                                <span class="faq-icon-wrap w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                                    <svg class="faq-chevron w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                    </svg>
                                </span>
                            </button>
                            <div id="faq-ans-2" class="faq-answer-grid">
                                <div class="faq-answer-inner">
                                    <div class="px-5 sm:pl-[4.5rem] sm:pr-7 pb-5 sm:pb-6 text-xs sm:text-sm text-muted leading-relaxed">
                                        Boleh banget! Pastikan pemilik kos mengizinkan hewan peliharaan dan pilih anabul dengan tag #CocokDiKos yang cenderung kalem serta nyaman di dalam ruangan.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button type="button" onclick="toggleFaq(this)" aria-expanded="false" aria-controls="faq-ans-3"
                                class="w-full px-5 sm:px-7 py-5 text-left flex items-center gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#E58D54]/60">
                                <span class="faq-index w-7 shrink-0 font-heading text-xs font-extrabold tracking-wider text-muted tabular-nums">03</span>
                                <span class="flex-1 font-heading font-bold text-sm sm:text-[15px] text-main leading-snug">Bagaimana jika hewan yang saya pilih belum divaksin atau disteril?</span>
                                <span class="faq-icon-wrap w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                                    <svg class="faq-chevron w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                    </svg>
                                </span>
                            </button>
                            <div id="faq-ans-3" class="faq-answer-grid">
                                <div class="faq-answer-inner">
                                    <div class="px-5 sm:pl-[4.5rem] sm:pr-7 pb-5 sm:pb-6 text-xs sm:text-sm text-muted leading-relaxed">
                                        Kami mencantumkan status medis secara jujur di setiap kartu. Tim PawHome juga memberikan rekomendasi klinik hewan rekanan di Semarang dengan tarif subsidi untuk vaksin dan steril.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="faq-item">
                            <button type="button" onclick="toggleFaq(this)" aria-expanded="false" aria-controls="faq-ans-4"
                                class="w-full px-5 sm:px-7 py-5 text-left flex items-center gap-4 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#E58D54]/60">
                                <span class="faq-index w-7 shrink-0 font-heading text-xs font-extrabold tracking-wider text-muted tabular-nums">04</span>
                                <span class="flex-1 font-heading font-bold text-sm sm:text-[15px] text-main leading-snug">Berapa lama proses verifikasi setelah saya mengirim form adopsi?</span>
                                <span class="faq-icon-wrap w-8 h-8 rounded-full flex items-center justify-center shrink-0">
                                    <svg class="faq-chevron w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                                    </svg>
                                </span>
                            </button>
                            <div id="faq-ans-4" class="faq-answer-grid">
                                <div class="faq-answer-inner">
                                    <div class="px-5 sm:pl-[4.5rem] sm:pr-7 pb-5 sm:pb-6 text-xs sm:text-sm text-muted leading-relaxed">
                                        Relawan kami memproses setiap pengajuan dalam 1×24 jam kerja dan akan langsung menghubungimu melalui WhatsApp untuk menjadwalkan sesi perkenalan.
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- ======================================
             VIEW 3: LAPOR HEWAN TERLANTAR (RESCUE)
             ====================================== -->
        <div id="view-rescue" class="view-panel <?= $initialView !== 'rescue' ? 'hidden-view' : '' ?> pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8">
            <div class="max-w-[1380px] mx-auto">
                <div class="text-center max-w-2xl mx-auto mb-12 space-y-3">
                    <h2 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                        Lapor Hewan Terlantar
                    </h2>
                    <p class="text-sm sm:text-base text-muted">
                        Menemukan kucing atau anjing yang butuh pertolongan di sekitar Semarang? Kirim laporan cepat agar tim relawan segera bergerak.
                    </p>
                </div>

                <!-- Unified Single Liquid Glass Container -->
                <div class="liquid-glass rounded-[28px] grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-[var(--glass-border-subtle)]">
                    <!-- Left: Rescue Form (POST ke MySQL) -->
                    <form method="POST" action="index.php?view=rescue" class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between gap-5">
                        <input type="hidden" name="action" value="rescue">
                        <div class="space-y-4">
                            <div class="pb-1">
                                <h3 class="font-heading font-bold text-lg text-main">Formulir Laporan Cepat</h3>
                                <p class="text-xs text-muted mt-0.5">Isi detail lokasi sejelas mungkin untuk mempercepat evakuasi relawan.</p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-muted mb-1.5">Nama Pelapor</label>
                                    <input name="reporter" required type="text" placeholder="Nama lengkapmu" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-muted mb-1.5">Nomor WhatsApp</label>
                                    <input name="phone" required type="tel" placeholder="08xxxxxxxxxx" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-muted mb-1.5">Jenis Hewan</label>
                                    <select name="species" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                        <option value="Kucing">Kucing</option>
                                        <option value="Anjing">Anjing</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-muted mb-1.5">Tingkat Urgensi</label>
                                    <select name="condition_label" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                        <option value="Luka / Sakit">Luka / Sakit (Darurat)</option>
                                        <option value="Anak Hewan Sendirian">Anak Hewan Sendirian</option>
                                        <option value="Terlantar / Butuh Rumah">Terlantar / Butuh Rumah</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted mb-1.5">Lokasi Detail</label>
                                <input name="location" required type="text" placeholder="Misal: Depan Kampus Undip Tembalang, Semarang" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-muted mb-1.5">Catatan Kondisi</label>
                                <textarea name="notes" required rows="3" placeholder="Ceritakan ciri-ciri dan kondisi hewan saat ditemukan..." class="glass-input w-full px-4 py-3 rounded-2xl text-sm"></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn-press w-full bg-accent text-white font-heading font-bold text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25">
                            Kirim Laporan Rescue
                        </button>
                    </form>

                    <!-- Right: Live Rescue Feed (dari MySQL) -->
                    <aside class="lg:col-span-5 flex flex-col justify-between">
                        <div class="px-6 sm:px-7 py-5 sm:py-6 border-b border-[var(--glass-border-subtle)] flex items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="font-heading font-bold text-base text-main">Laporan Terbaru</h3>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-heading font-bold bg-accent-soft text-accent tabular-nums">
                                        <?= count($rescueReports) ?>
                                    </span>
                                </div>
                                <p class="text-[11px] text-muted mt-0.5">Pantauan laporan warga area Semarang</p>
                            </div>
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full glass-input text-[11px] font-heading font-bold text-accent shrink-0">
                                <span class="relative flex h-2 w-2">
                                    <span class="live-pulse-ring absolute inline-flex h-full w-full rounded-full bg-[#E58D54]"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-[#E58D54]"></span>
                                </span>
                                <span>Live Update</span>
                            </span>
                        </div>

                        <div class="flex-1 divide-y divide-[var(--glass-border-subtle)] max-h-[430px] overflow-y-auto no-scrollbar">
                            <?php if (empty($rescueReports)): ?>
                                <div class="p-8 text-center text-xs text-muted">
                                    Belum ada laporan rescue aktif saat ini.
                                </div>
                            <?php else: ?>
                                <?php foreach ($rescueReports as $r):
                                    $isDone      = $r['status'] === 'Selesai';
                                    $isActive    = $r['status'] === 'Tim Meluncur';
                                    $statusClass = $isDone
                                        ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25'
                                        : ($isActive
                                            ? 'bg-amber-500/15 text-amber-400 border border-amber-500/25'
                                            : 'bg-accent-soft text-accent border border-[#E58D54]/25');
                                    $dotColor = $isDone ? 'bg-emerald-400' : ($isActive ? 'bg-amber-400' : 'bg-[#E58D54]');
                                ?>
                                    <article class="rescue-feed-item px-6 sm:px-7 py-5 space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                                <span class="px-2.5 py-0.5 rounded-full glass-input text-[11px] font-heading font-bold text-main"><?= e($r['species']) ?></span>
                                                <span class="text-xs font-heading font-bold text-main truncate"><?= e($r['condition_label']) ?></span>
                                            </div>
                                            <span class="shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-heading font-bold <?= $statusClass ?>">
                                                <span class="w-1.5 h-1.5 rounded-full <?= $dotColor ?>"></span>
                                                <span><?= e($r['status']) ?></span>
                                            </span>
                                        </div>

                                        <div class="pl-3 border-l-2 border-[#E58D54]/60 space-y-1.5">
                                            <div class="flex items-start gap-1.5 text-xs font-semibold text-main">
                                                <svg class="w-3.5 h-3.5 text-accent shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.2-6-9.8a6 6 0 1112 0C18 15.8 12 21 12 21z"/>
                                                    <circle cx="12" cy="11.2" r="2"/>
                                                </svg>
                                                <span><?= e($r['location']) ?></span>
                                            </div>
                                            <p class="text-xs text-muted leading-relaxed"><?= e($r['notes']) ?></p>
                                        </div>

                                        <div class="flex items-center justify-between text-[11px] text-muted pt-0.5">
                                            <span class="inline-flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                                                    <circle cx="12" cy="7" r="4"/>
                                                </svg>
                                                <span>Pelapor: <strong class="text-main font-semibold"><?= e($r['reporter']) ?></strong></span>
                                            </span>
                                            <span class="inline-flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 opacity-70" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <circle cx="12" cy="12" r="9"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                                                </svg>
                                                <span><?= e(time_ago_id($r['created_at'])) ?></span>
                                            </span>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <div class="px-6 sm:px-7 py-4 border-t border-[var(--glass-border-subtle)] bg-accent-soft/40 rounded-b-[28px] lg:rounded-bl-none lg:rounded-br-[28px] flex items-center gap-2.5 text-[11px] text-muted">
                            <svg class="w-4 h-4 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="12" r="9"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/>
                            </svg>
                            <span>Rata-rata respons tim relawan area Semarang: <strong class="text-main">15–30 menit</strong>.</span>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </main>

    <!-- ==========================================
         CAPSULE FOOTER
         ========================================== -->
    <footer class="px-4 sm:px-6 lg:px-8 pb-8 pt-6 mt-auto">
        <div class="max-w-[1380px] mx-auto liquid-glass rounded-full px-6 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs sm:text-sm">
            <div class="flex items-center gap-2 font-heading font-bold text-main">
                <span>Paw<span class="text-accent">Home</span> — Adopsi Hewan Peliharaan</span>
            </div>
            <p class="text-muted text-xs">© 2026 Proyek Pemrograman Web Dasar</p>
        </div>
    </footer>

    <!-- ==========================================
         MODAL: INFO & DAFTAR FOSTER SEMENTARA
         ========================================== -->
    <div id="fosterModal" class="modal-backdrop fixed inset-0 z-50 bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeModalOnBackdrop(event, 'fosterModal')">
        <div class="modal-panel liquid-glass-strong rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-6 sm:p-8 relative">
            <button type="button" onclick="closeModal('fosterModal')" aria-label="Tutup" class="absolute top-5 right-5 w-9 h-9 rounded-full glass-input flex items-center justify-center text-muted hover:text-main">✕</button>
            <div class="space-y-2 mb-5 pr-8">
                <h3 class="font-heading font-extrabold text-xl sm:text-2xl text-main">Jadi Foster Sementara</h3>
                <p class="text-xs sm:text-sm text-muted leading-relaxed">
                    Bantu merawat anabul hasil rescue selama 1–3 minggu sambil menunggu pengadopsi tetap.
                </p>
            </div>

            <div class="glass-input rounded-2xl p-4 mb-5 space-y-2.5 text-xs sm:text-sm">
                <div class="flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-accent shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <p class="text-main">Pakan dasar, pasir, dan kebutuhan obat darurat disediakan tim PawHome.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-accent shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <p class="text-main">Kamu cukup menyediakan sudut aman di rumah atau kos dan update singkat seminggu sekali.</p>
                </div>
                <div class="flex items-start gap-2.5">
                    <svg class="w-4 h-4 text-accent shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    <p class="text-main">Durasi fleksibel dan bisa diprioritaskan ke anabul yang sudah jinak & tenang.</p>
                </div>
            </div>

            <form method="POST" action="index.php" class="space-y-3.5">
                <input type="hidden" name="action" value="foster">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs text-muted mb-1">Nama Lengkap</label>
                        <input name="name" required type="text" placeholder="Nama kamu" class="glass-input w-full px-3.5 py-2.5 rounded-xl text-sm">
                    </div>
                    <div>
                        <label class="block text-xs text-muted mb-1">Nomor WhatsApp</label>
                        <input name="phone" required type="tel" placeholder="08xxxxxxxxxx" class="glass-input w-full px-3.5 py-2.5 rounded-xl text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs text-muted mb-1">Area Tempat Tinggal</label>
                    <input name="area" required type="text" placeholder="Misal: Tembalang, Banyumanik, Pedurungan" class="glass-input w-full px-3.5 py-2.5 rounded-xl text-sm">
                </div>
                <label class="flex items-start gap-2.5 text-xs text-muted cursor-pointer pt-1">
                    <input type="checkbox" required class="mt-0.5 accent-[#E58D54] rounded cursor-pointer">
                    <span>Saya siap menyediakan ruang sementara yang aman selama masa pemulihan/tunggu adopsi.</span>
                </label>
                <button type="submit" class="btn-press w-full bg-accent text-white font-heading font-bold text-sm py-3 rounded-2xl shadow-lg shadow-[#D47A42]/20">
                    Daftar Sebagai Foster
                </button>
            </form>
        </div>
    </div>

    <!-- ==========================================
         FLOATING COMPARE DOCK & COMPARE MODAL
         ========================================== -->
    <div id="compareDock" class="compare-dock fixed bottom-5 left-1/2 z-40 w-[calc(100%-1.5rem)] max-w-xl">
        <div class="liquid-glass-strong rounded-full px-3 sm:px-4 py-2.5 flex items-center justify-between gap-2.5 shadow-2xl">
            <div id="compareDockSlots" class="flex items-center gap-2 min-w-0 flex-1 overflow-x-auto no-scrollbar"></div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick="clearCompare()" title="Bersihkan pilihan" aria-label="Bersihkan pilihan bandingkan"
                    class="btn-press w-9 h-9 rounded-full glass-input text-muted hover:text-main flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                <button type="button" id="compareDockCta" onclick="openCompareModal()"
                    class="btn-press bg-accent text-white font-heading font-bold text-xs px-4 sm:px-5 py-2.5 rounded-full shadow-md shadow-[#D47A42]/25 whitespace-nowrap">
                    Bandingkan →
                </button>
            </div>
        </div>
    </div>

    <div id="compareModal" class="modal-backdrop fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeModalOnBackdrop(event, 'compareModal')">
        <div class="modal-panel liquid-glass-strong rounded-3xl max-w-3xl w-full max-h-[90vh] overflow-y-auto p-6 sm:p-8 relative">
            <button type="button" onclick="closeModal('compareModal')" aria-label="Tutup" class="absolute top-5 right-5 w-9 h-9 rounded-full glass-input flex items-center justify-center text-muted hover:text-main">✕</button>
            <div class="mb-6 pr-10">
                <span class="text-[11px] font-heading font-bold uppercase tracking-widest text-accent">Compare Mode</span>
                <h3 class="font-heading font-extrabold text-xl sm:text-2xl text-main mt-0.5">Perbandingan 2 Anabul</h3>
                <p class="text-xs sm:text-sm text-muted mt-1">Lihat profil medis, karakter, dan estimasi biaya bulanan secara berdampingan.</p>
            </div>
            <div id="compareModalBody"></div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 liquid-glass-strong px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-semibold text-main shadow-2xl translate-y-20 opacity-0 pointer-events-none transition-all duration-300"></div>

    <!-- Injeksi Data MySQL & Flash Toast untuk assets/js/app.js -->
    <script>
        window.PAWHOME_PETS = <?= json_encode($petsData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
        window.PAWHOME_FLASH = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>