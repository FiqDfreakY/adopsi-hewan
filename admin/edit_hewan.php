<?php
/**
 * ==========================================================
 * PAWHOME — HALAMAN DETAIL ANABUL & FORMULIR ADOPSI
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/koneksi.php';

$petId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pet   = null;

/* ==========================================================
   1. AMBIL DATA ANABUL BERDASARKAN ID
   ========================================================== */
if ($petId > 0) {
    try {
        $stmt = $conn->prepare(
            "SELECT id, name, species, breed, age, gender, vaccinated, sterilized, tags, bio, img, status, created_at
             FROM pets
             WHERE id = ?
             LIMIT 1"
        );
        $stmt->bind_param('i', $petId);
        $stmt->execute();
        $result = $stmt->get_result();
        $pet = $result->fetch_assoc() ?: null;
        $stmt->close();
    } catch (Throwable $e) {
        $pet = null;
    }
}

/* ==========================================================
   2. PROSES FORM PENGAJUAN ADOPSI (POST -> MYSQL)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'adopt') {
    $postPetId = (int) ($_POST['pet_id'] ?? 0);
    $adopter   = trim($_POST['adopter'] ?? '');
    $phone     = trim($_POST['phone'] ?? '');
    $residence = trim($_POST['residence'] ?? 'Rumah Pribadi');
    $reason    = trim($_POST['reason'] ?? '');

    if ($postPetId <= 0 || !$pet || (int) $pet['id'] !== $postPetId) {
        set_flash('Data anabul tidak ditemukan.', 'error');
        header('Location: index.php?view=katalog');
        exit;
    }

    if ($pet['status'] !== 'Tersedia') {
        set_flash("Maaf, {$pet['name']} saat ini sudah diadopsi oleh keluarga lain.", 'info');
        header('Location: detail.php?id=' . $postPetId);
        exit;
    }

    if ($adopter === '' || $phone === '') {
        set_flash('Mohon lengkapi nama lengkap dan nomor WhatsApp terlebih dahulu.', 'error');
        header('Location: detail.php?id=' . $postPetId);
        exit;
    }

    $allowedResidences = ['Rumah Pribadi', 'Kos Pet-Friendly', 'Apartemen'];
    if (!in_array($residence, $allowedResidences, true)) {
        $residence = 'Rumah Pribadi';
    }

    try {
        $stmt = $conn->prepare(
            "INSERT INTO applications (pet_id, pet_name, adopter, phone, residence, reason, status)
             VALUES (?, ?, ?, ?, ?, ?, 'Menunggu')"
        );
        $stmt->bind_param('isssss', $postPetId, $pet['name'], $adopter, $phone, $residence, $reason);
        $stmt->execute();
        $stmt->close();

        set_flash("Pengajuan adopsi untuk {$pet['name']} berhasil dikirim! Relawan kami akan menghubungimu via WhatsApp dalam 1×24 jam.");
    } catch (Throwable $e) {
        set_flash('Gagal mengirim pengajuan adopsi. Silakan coba beberapa saat lagi.', 'error');
    }

    // Redirect (PRG Pattern) agar refresh halaman tidak mengirim ulang data form
    header('Location: detail.php?id=' . $postPetId);
    exit;
}

/* ==========================================================
   3. AMBIL REKOMENDASI ANABUL LAINNYA & METADATA HALAMAN
   ========================================================== */
$otherPets = [];
try {
    $stmt = $conn->prepare(
        "SELECT id, name, species, breed, age, gender, vaccinated, sterilized, tags, img
         FROM pets
         WHERE status = 'Tersedia' AND id != ?
         ORDER BY id DESC
         LIMIT 3"
    );
    $stmt->bind_param('i', $petId);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $otherPets[] = $row;
    }
    $stmt->close();
} catch (Throwable $e) {
    $otherPets = [];
}

$pendingCount = get_pending_count($conn);
$flash        = get_flash();
$adminUrl     = is_admin_logged_in() ? 'admin/dashboard.php' : 'admin/login.php';
$pageTitle    = $pet ? e($pet['name']) . ' — Detail Adopsi PawHome' : 'Anabul Tidak Ditemukan — PawHome';

// Siapkan tag & estimasi biaya dasar untuk anabul terpilih
$petTags = $pet ? array_values(array_filter(array_map('trim', explode(',', (string) $pet['tags'])))) : [];
$estMonthly = ($pet && $pet['species'] === 'Anjing') ? 'Rp 505.000 / bulan' : 'Rp 385.000 / bulan';
$cardAccents = ['#C98A63', '#D68A8A', '#D9B27C'];
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>

    <!-- Sinkronisasi tema gelap/terang sebelum render -->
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="min-h-screen flex flex-col">

    <!-- ==========================================
         FLOATING LIQUID GLASS NAVBAR
         ========================================== -->
    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 lg:px-8 pointer-events-none">
        <nav class="max-w-[1380px] mx-auto liquid-glass rounded-full px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 pointer-events-auto">
            <a href="index.php" class="flex items-center gap-2.5 pl-1 pr-2 group text-left">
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

            <!-- Center Desktop Navigation Track -->
            <div id="mainNavTrack" data-active-page="katalog" class="nav-track hidden md:inline-flex">
                <div id="mainNavSlider" class="liquid-slider"></div>
                <a href="index.php" data-view="beranda" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Beranda</a>
                <a href="index.php?view=katalog" data-view="katalog" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-bold text-white">Katalog</a>
                <a href="index.php?view=panduan" data-view="panduan" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Panduan & Biaya</a>
                <a href="index.php?view=rescue" data-view="rescue" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Lapor Rescue</a>
            </div>

            <!-- Right Actions -->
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
                <a href="index.php" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Beranda</a>
                <a href="index.php?view=katalog" class="px-3 py-1.5 rounded-full text-xs font-heading font-bold bg-accent text-white">Katalog</a>
                <a href="index.php?view=panduan" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Panduan</a>
                <a href="index.php?view=rescue" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Rescue</a>
            </div>
        </div>
    </header>

    <!-- ==========================================
         MAIN CONTENT: DETAIL ANABUL & FORM ADOPSI
         ========================================== -->
    <main class="flex-1 pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8 page-enter">
        <div class="max-w-[1380px] mx-auto space-y-12">

            <!-- Back Link -->
            <div>
                <a href="index.php?view=katalog"
                    class="btn-press inline-flex items-center gap-2 liquid-glass px-4 py-2 rounded-full text-xs sm:text-sm font-heading font-bold text-main hover:text-accent">
                    <span>←</span>
                    <span>Kembali ke Katalog</span>
                </a>
            </div>

            <?php if (!$pet): ?>
                <!-- Empty / Not Found State -->
                <section class="liquid-glass rounded-[32px] p-10 sm:p-14 text-center max-w-2xl mx-auto space-y-4">
                    <div class="w-16 h-16 rounded-full bg-accent-soft text-accent mx-auto flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                    </div>
                    <h1 class="font-heading text-2xl sm:text-3xl font-extrabold text-main">Anabul Tidak Ditemukan</h1>
                    <p class="text-sm text-muted leading-relaxed">
                        Data anabul yang kamu cari mungkin sudah dihapus atau tautannya kurang tepat. Yuk lihat sahabat lain yang masih menunggu di katalog.
                    </p>
                    <div class="pt-2">
                        <a href="index.php?view=katalog" class="btn-press inline-flex items-center gap-2 bg-accent text-white font-heading font-bold text-sm px-6 py-3 rounded-full shadow-lg shadow-[#D47A42]/25">
                            <span>Jelajahi Katalog Anabul</span>
                            <span>→</span>
                        </a>
                    </div>
                </section>
            <?php else: ?>
                <!-- Unified 2-Column Detail & Adoption Section -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                    <!-- Left Column: Visual Portrait + Full Medical & Personality Profile -->
                    <div class="lg:col-span-7 space-y-6">
                        <div class="liquid-glass rounded-[32px] overflow-hidden">
                            <!-- Hero Photo -->
                            <div class="relative h-72 sm:h-[420px] overflow-hidden">
                                <img src="<?= e(resolve_pet_img($pet['img'])) ?>"
                                     onerror="this.src='https://placehold.co/800x600/2A1E17/E58D54?text=<?= urlencode($pet['name']) ?>'"
                                     alt="<?= e($pet['name']) ?>"
                                     class="w-full h-full object-cover object-center">
                                <div class="absolute inset-x-0 bottom-0 h-36 bg-gradient-to-t from-black/80 via-black/35 to-transparent pointer-events-none"></div>

                                <!-- Status Badge -->
                                <div class="absolute top-4 left-4 flex items-center gap-2">
                                    <span class="px-3.5 py-1.5 rounded-full text-xs font-heading font-bold backdrop-blur-md border <?= $pet['status'] === 'Tersedia' ? 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30' : 'bg-black/55 text-white/90 border-white/20' ?>">
                                        <?= $pet['status'] === 'Tersedia' ? '● Siap Diadopsi' : '✓ Sudah Diadopsi' ?>
                                    </span>
                                    <span class="px-3 py-1.5 rounded-full bg-black/45 backdrop-blur-md border border-white/15 text-xs font-heading font-bold text-white">
                                        <?= e($pet['species']) ?>
                                    </span>
                                </div>

                                <!-- Name & Breed Overlay -->
                                <div class="absolute inset-x-6 bottom-5 flex flex-wrap items-end justify-between gap-3">
                                    <div>
                                        <h1 class="font-heading text-3xl sm:text-4xl font-extrabold text-white leading-tight"><?= e($pet['name']) ?></h1>
                                        <p class="text-sm text-white/85 mt-0.5"><?= e($pet['breed']) ?> • <?= e($pet['gender']) ?></p>
                                    </div>
                                    <span class="px-3.5 py-1.5 rounded-full bg-black/45 backdrop-blur-md border border-white/20 text-xs sm:text-sm font-heading font-bold text-white">
                                        Umur <?= e($pet['age']) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Profile Details Body -->
                            <div class="p-6 sm:p-8 space-y-6">
                                <!-- Quick Spec Grid -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                    <div class="glass-input rounded-2xl p-3.5">
                                        <p class="text-[10px] font-heading font-bold uppercase tracking-wider text-muted">Gender</p>
                                        <p class="font-heading font-bold text-sm text-main mt-1">
                                            <?= $pet['gender'] === 'Betina' ? '♀ Betina' : '♂ Jantan' ?>
                                        </p>
                                    </div>
                                    <div class="glass-input rounded-2xl p-3.5">
                                        <p class="text-[10px] font-heading font-bold uppercase tracking-wider text-muted">Vaksinasi</p>
                                        <p class="font-heading font-bold text-sm mt-1 <?= $pet['vaccinated'] ? 'text-emerald-400' : 'text-muted' ?>">
                                            <?= $pet['vaccinated'] ? '✓ Sudah Vaksin' : 'Belum Vaksin' ?>
                                        </p>
                                    </div>
                                    <div class="glass-input rounded-2xl p-3.5">
                                        <p class="text-[10px] font-heading font-bold uppercase tracking-wider text-muted">Sterilisasi</p>
                                        <p class="font-heading font-bold text-sm mt-1 <?= $pet['sterilized'] ? 'text-accent' : 'text-muted' ?>">
                                            <?= $pet['sterilized'] ? '✓ Sudah Steril' : 'Belum Steril' ?>
                                        </p>
                                    </div>
                                    <div class="glass-input rounded-2xl p-3.5">
                                        <p class="text-[10px] font-heading font-bold uppercase tracking-wider text-muted">Est. Biaya</p>
                                        <p class="font-heading font-bold text-xs sm:text-sm text-main mt-1 tabular-nums"><?= e($estMonthly) ?></p>
                                    </div>
                                </div>

                                <!-- Bio Story -->
                                <div class="pl-4 border-l-2 border-[#E58D54] space-y-2">
                                    <h2 class="font-heading text-xs font-extrabold uppercase tracking-widest text-accent">Tentang <?= e($pet['name']) ?></h2>
                                    <p class="text-sm sm:text-base text-main leading-relaxed">
                                        <?= nl2br(e($pet['bio'])) ?>
                                    </p>
                                </div>

                                <!-- Personality Tags -->
                                <?php if (!empty($petTags)): ?>
                                    <div class="space-y-2.5">
                                        <p class="text-[11px] font-heading font-bold uppercase tracking-wider text-muted">Karakter & Kebiasaan</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($petTags as $tag): ?>
                                                <span class="px-3 py-1 rounded-full bg-accent-soft text-accent text-xs font-heading font-semibold">
                                                    #<?= e($tag) ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Helpful Link to Cost Calculator -->
                                <div class="glass-input rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="space-y-0.5">
                                        <p class="font-heading font-bold text-xs sm:text-sm text-main">Ingin hitung rincian pakan & perawatan bulanan?</p>
                                        <p class="text-xs text-muted">Sesuaikan dengan kualitas pakan dan frekuensi grooming pilihanmu.</p>
                                    </div>
                                    <a href="index.php?view=panduan" class="btn-press shrink-0 px-4 py-2 rounded-full bg-accent-soft text-accent font-heading font-bold text-xs hover:brightness-110 text-center">
                                        Buka Kalkulator →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Adoption Application Form (Sticky) -->
                    <aside class="lg:col-span-5 lg:sticky lg:top-28">
                        <div class="liquid-glass rounded-[32px] p-6 sm:p-8 space-y-6">
                            <?php if ($pet['status'] !== 'Tersedia'): ?>
                                <div class="text-center py-6 space-y-4">
                                    <div class="w-14 h-14 rounded-full bg-emerald-500/15 text-emerald-400 mx-auto flex items-center justify-center">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </div>
                                    <h2 class="font-heading text-xl sm:text-2xl font-extrabold text-main">
                                        <?= e($pet['name']) ?> Sudah Menemukan Rumah!
                                    </h2>
                                    <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                        Terima kasih atas antusiasmemu. Masih banyak sahabat lain di PawHome yang menunggu keluarga hangat sepertimu.
                                    </p>
                                    <a href="index.php?view=katalog" class="btn-press inline-flex items-center justify-center gap-2 w-full bg-accent text-white font-heading font-bold text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25">
                                        <span>Lihat Anabul Lainnya</span>
                                        <span>→</span>
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="space-y-1.5">
                                    <span class="text-[11px] font-heading font-bold uppercase tracking-widest text-accent">Formulir Adopsi Gratis</span>
                                    <h2 class="font-heading text-2xl font-extrabold text-main">Ajukan Adopsi <?= e($pet['name']) ?></h2>
                                    <p class="text-xs sm:text-sm text-muted leading-relaxed">
                                        Isi data singkat di bawah ini. Relawan PawHome akan menghubungimu lewat WhatsApp dalam 1×24 jam untuk sesi kenalan.
                                    </p>
                                </div>

                                <form method="POST" action="detail.php?id=<?= (int) $pet['id'] ?>" class="space-y-4">
                                    <input type="hidden" name="action" value="adopt">
                                    <input type="hidden" name="pet_id" value="<?= (int) $pet['id'] ?>">

                                    <div>
                                        <label for="adoptName" class="block text-xs font-semibold text-muted mb-1.5">Nama Lengkap</label>
                                        <input id="adoptName" name="adopter" required type="text" placeholder="Nama lengkap kamu"
                                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                    </div>

                                    <div>
                                        <label for="adoptPhone" class="block text-xs font-semibold text-muted mb-1.5">Nomor WhatsApp Aktif</label>
                                        <input id="adoptPhone" name="phone" required type="tel" placeholder="08xxxxxxxxxx"
                                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                    </div>

                                    <div>
                                        <label for="adoptResidence" class="block text-xs font-semibold text-muted mb-1.5">Tempat Tinggal Saat Ini</label>
                                        <select id="adoptResidence" name="residence" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                            <option value="Rumah Pribadi">Tinggal di Rumah Pribadi</option>
                                            <option value="Kos Pet-Friendly">Tinggal di Kos Pet-Friendly</option>
                                            <option value="Apartemen">Tinggal di Apartemen</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label for="adoptReason" class="block text-xs font-semibold text-muted mb-1.5">Alasan & Kesiapan Merawat</label>
                                        <textarea id="adoptReason" name="reason" rows="3" required
                                            placeholder="Ceritakan singkat lingkungan tempat tinggal dan alasan ingin mengadopsi <?= e($pet['name']) ?>..."
                                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm"></textarea>
                                    </div>

                                    <label class="flex items-start gap-2.5 text-xs text-muted cursor-pointer pt-1">
                                        <input type="checkbox" required class="mt-0.5 accent-[#E58D54] rounded cursor-pointer">
                                        <span>Saya berkomitmen merawat <?= e($pet['name']) ?> dengan penuh kasih sayang, menyediakan pakan & kesehatan rutin, serta tidak memperjualbelikannya.</span>
                                    </label>

                                    <button type="submit"
                                        class="btn-press w-full bg-accent text-white font-heading font-bold text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25">
                                        Kirim Pengajuan Adopsi
                                    </button>
                                </form>

                                <div class="pt-2 border-t border-[var(--glass-border-subtle)] flex items-center gap-2.5 text-[11px] text-muted">
                                    <svg class="w-4 h-4 text-accent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                    <span>Adopsi di PawHome <strong>gratis tanpa biaya pembelian</strong>.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </aside>
                </section>
            <?php endif; ?>

            <!-- ==========================================
                 REKOMENDASI ANABUL LAINNYA
                 ========================================== -->
            <?php if (!empty($otherPets)): ?>
                <section class="pt-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                        <div>
                            <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main">Anabul Lain yang Menunggu</h2>
                            <p class="text-sm text-muted mt-1">Kenalan juga dengan sahabat lain yang siap diajak pulang.</p>
                        </div>
                        <a href="index.php?view=katalog" class="text-xs sm:text-sm font-heading font-bold text-accent hover:underline">
                            Lihat Semua Katalog →
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($otherPets as $idx => $op):
                            $accent = $cardAccents[$idx % count($cardAccents)];
                            $opTags = array_values(array_filter(array_map('trim', explode(',', (string) $op['tags']))));
                        ?>
                            <article class="pet-card rounded-[28px] overflow-hidden flex flex-col">
                                <div class="relative h-56 overflow-hidden">
                                    <div class="absolute -top-12 -left-10 w-72 h-72 rounded-full opacity-95" style="background: <?= $accent ?>;"></div>
                                    <img src="<?= e(resolve_pet_img($op['img'])) ?>"
                                         onerror="this.src='https://placehold.co/600x480/2A1E17/E58D54?text=<?= urlencode($op['name']) ?>'"
                                         alt="<?= e($op['name']) ?>"
                                         class="relative z-10 w-full h-full object-cover object-center transition-transform duration-500 hover:scale-105">
                                    <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-black/75 via-black/35 to-transparent z-20 pointer-events-none"></div>
                                    <div class="absolute inset-x-4 bottom-3.5 z-30 flex items-end justify-between gap-2">
                                        <div class="min-w-0">
                                            <h3 class="font-heading text-xl font-extrabold text-white leading-tight truncate"><?= e($op['name']) ?></h3>
                                            <p class="text-xs text-white/80 truncate"><?= e($op['breed']) ?></p>
                                        </div>
                                        <span class="shrink-0 text-xs font-heading font-bold text-white/95 bg-black/35 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/15">
                                            <?= e($op['age']) ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                                    <div class="pl-3.5 border-l-2 space-y-2" style="border-color: <?= $accent ?>;">
                                        <div class="flex items-center gap-3 text-xs text-muted">
                                            <span><?= e($op['species']) ?></span>
                                            <span>•</span>
                                            <span><?= e($op['gender']) ?></span>
                                            <span>•</span>
                                            <span class="<?= $op['vaccinated'] ? 'text-emerald-400 font-semibold' : '' ?>">
                                                <?= $op['vaccinated'] ? 'Vaksin' : 'Belum Vaksin' ?>
                                            </span>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5">
                                            <?php foreach ($opTags as $t): ?>
                                                <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-accent-soft text-accent">#<?= e($t) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <a href="detail.php?id=<?= (int) $op['id'] ?>"
                                        class="btn-press w-full bg-accent text-white font-heading font-bold text-xs sm:text-sm py-3 rounded-2xl shadow-md shadow-[#D47A42]/20 text-center block">
                                        Lihat Detail & Adopsi
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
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

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 liquid-glass-strong px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-semibold text-main shadow-2xl translate-y-20 opacity-0 pointer-events-none transition-all duration-300"></div>

    <script>
        window.PAWHOME_FLASH = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/js/app.js"></script>
</body>
</html>