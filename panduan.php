<?php
/**
 * ==========================================================
 * PAWHOME — HALAMAN PANDUAN, KALKULATOR BIAYA & FAQ
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/koneksi.php';

$pendingCount = get_pending_count($conn);
$flash        = get_flash();
$adminUrl     = is_admin_logged_in() ? 'admin/dashboard.php' : 'admin/login.php';
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan & Estimasi Biaya — PawHome</title>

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
            <div id="mainNavTrack" data-active-page="panduan" class="nav-track hidden md:inline-flex">
                <div id="mainNavSlider" class="liquid-slider"></div>
                <a href="index.php" data-view="beranda" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Beranda</a>
                <a href="index.php?view=katalog" data-view="katalog" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Katalog</a>
                <a href="panduan.php" data-view="panduan" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-bold text-white">Panduan & Biaya</a>
                <a href="index.php?view=rescue" data-view="rescue" class="nav-tab-btn px-4 lg:px-5 py-2 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Lapor Rescue</a>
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
                <a href="index.php" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Beranda</a>
                <a href="index.php?view=katalog" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Katalog</a>
                <a href="panduan.php" class="px-3 py-1.5 rounded-full text-xs font-heading font-bold bg-accent text-white">Panduan</a>
                <a href="index.php?view=rescue" class="px-3 py-1.5 rounded-full text-xs font-heading font-semibold text-muted">Rescue</a>
            </div>
        </div>
    </header>

    <!-- ==========================================
         MAIN CONTENT: KALKULATOR, PANDUAN & FAQ
         ========================================== -->
    <main class="flex-1 pt-32 sm:pt-36 pb-20 px-4 sm:px-6 lg:px-8 page-enter">
        <div class="max-w-[1380px] mx-auto space-y-16 lg:space-y-20">

            <!-- ==========================================
                 1. KALKULATOR ESTIMASI BIAYA BULANAN
                 ========================================== -->
            <section class="space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-3">
                    <h1 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                        Kalkulator Estimasi Biaya Bulanan
                    </h1>
                    <p class="text-sm sm:text-base text-muted">
                        Rencanakan anggaran perawatan anabul sejak awal agar mereka selalu sehat, kenyang, dan bahagia.
                    </p>
                </div>

                <!-- Calculator Card -->
                <div class="liquid-glass rounded-3xl p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Left Controls -->
                    <div class="lg:col-span-7 space-y-6">
                        <!-- Species Toggle Track -->
                        <div>
                            <label class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-2.5">Jenis Hewan</label>
                            <div id="calcSpeciesTrack" class="pill-track">
                                <div id="calcSpeciesSlider" class="liquid-slider"></div>
                                <button type="button" data-species="Kucing" onclick="setCalcSpecies('Kucing')" class="pill-tab-btn px-6 py-2 text-xs sm:text-sm font-heading font-bold text-white">Kucing</button>
                                <button type="button" data-species="Anjing" onclick="setCalcSpecies('Anjing')" class="pill-tab-btn px-6 py-2 text-xs sm:text-sm font-heading font-semibold text-muted">Anjing</button>
                            </div>
                        </div>

                        <!-- Food Tier Sliding Pill Track -->
                        <div>
                            <label class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-2.5">Kualitas Pakan</label>
                            <div id="calcTierTrack" class="pill-track !grid grid-cols-3 w-full">
                                <div id="calcTierSlider" class="liquid-slider"></div>
                                <button type="button" data-tier="ekonomis" onclick="setCalcTier('ekonomis')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Ekonomis</button>
                                <button type="button" data-tier="menengah" onclick="setCalcTier('menengah')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-bold text-white">Menengah</button>
                                <button type="button" data-tier="premium" onclick="setCalcTier('premium')" class="pill-tab-btn py-2.5 px-3 text-xs sm:text-sm font-heading font-semibold text-muted hover:text-main">Premium</button>
                            </div>
                        </div>

                        <!-- Custom Liquid Glass Grooming Slider -->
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

                        <!-- Emergency Vet Fund -->
                        <label class="flex items-center justify-between gap-4 glass-input p-4 rounded-2xl cursor-pointer">
                            <div>
                                <p class="font-heading font-bold text-sm text-main">Tabungan Kesehatan & Vaksin</p>
                                <p class="text-xs text-muted">Disarankan Rp 75.000/bulan untuk dana darurat dokter hewan.</p>
                            </div>
                            <input id="vetFundCheck" type="checkbox" checked onchange="renderCalculator()" class="w-5 h-5 accent-[#E58D54] rounded cursor-pointer shrink-0">
                        </label>
                    </div>

                    <!-- Right Summary Panel -->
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

                        <a href="index.php?view=katalog"
                            class="btn-press w-full bg-accent text-white font-heading font-bold text-xs sm:text-sm py-3.5 rounded-2xl shadow-lg shadow-[#D47A42]/25 flex items-center justify-center gap-2">
                            <span>Pilih Anabul di Katalog</span>
                            <span>→</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- ==========================================
                 2. PANDUAN SINGKAT ADAPTASI MINGGU PERTAMA
                 ========================================== -->
            <section class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div>
                        <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tight text-main">Bekal Minggu Pertama</h2>
                        <p class="text-sm text-muted mt-1">Tiga hal sederhana agar anabul cepat merasa aman di rumah barunya.</p>
                    </div>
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

            <!-- ==========================================
                 3. FAQ ACCORDION (EXCLUSIVE AUTO-CLOSE)
                 ========================================== -->
            <section class="pt-4 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
                <!-- Left Editorial Intro -->
                <div class="lg:col-span-4 space-y-3 text-center lg:text-left lg:sticky lg:top-28">
                    <h2 class="font-heading text-2xl sm:text-3xl lg:text-[2.1rem] font-extrabold tracking-tight leading-tight text-main">
                        Masih Ada yang<br class="hidden lg:block"> Bikin Penasaran?
                    </h2>
                    <p class="text-sm text-muted leading-relaxed max-w-md mx-auto lg:mx-0">
                        Jawaban singkat seputar biaya adopsi, aturan tinggal di kos, vaksinasi, dan alur verifikasi relawan PawHome.
                    </p>
                </div>

                <!-- Right Unified Liquid Glass Accordion -->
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