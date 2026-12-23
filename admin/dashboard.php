<?php
/**
 * ==========================================================
 * PAWHOME — DASHBOARD PANEL ADMIN (CRUD & VERIFIKASI)
 * Lokasi file: admin/dashboard.php
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/../koneksi.php';

// Wajib login sebagai admin sebelum mengakses halaman ini
require_admin();

$allowedTabs = ['pets', 'apps', 'rescues', 'fosters'];
$activeTab   = $_GET['tab'] ?? 'pets';
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'pets';
}

/* ==========================================================
   1. PROSES AKSI POST (HAPUS HEWAN & UPDATE STATUS)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $redirectTab = $_POST['redirect_tab'] ?? $activeTab;
    if (!in_array($redirectTab, $allowedTabs, true)) {
        $redirectTab = 'pets';
    }

    // A. Hapus data hewan dari katalog
    if ($action === 'delete_pet') {
        $petId = (int) ($_POST['pet_id'] ?? 0);
        if ($petId > 0) {
            try {
                // Ambil info gambar dulu sebelum dihapus agar file lokal ikut bersih
                $stmtSel = $conn->prepare("SELECT name, img FROM pets WHERE id = ? LIMIT 1");
                $stmtSel->bind_param('i', $petId);
                $stmtSel->execute();
                $targetPet = $stmtSel->get_result()->fetch_assoc();
                $stmtSel->close();

                if ($targetPet) {
                    $stmtDel = $conn->prepare("DELETE FROM pets WHERE id = ?");
                    $stmtDel->bind_param('i', $petId);
                    $stmtDel->execute();
                    $stmtDel->close();

                    // Hapus file foto lokal jika tersimpan di assets/img/
                    $imgPath = (string) ($targetPet['img'] ?? '');
                    if (str_starts_with($imgPath, 'assets/img/')) {
                        $fullPath = realpath(__DIR__ . '/../' . $imgPath);
                        $imgRoot  = realpath(__DIR__ . '/../assets/img');
                        if ($fullPath && $imgRoot && str_starts_with($fullPath, $imgRoot) && is_file($fullPath)) {
                            @unlink($fullPath);
                        }
                    }

                    set_flash('Data anabul "' . $targetPet['name'] . '" berhasil dihapus dari katalog.');
                }
            } catch (Throwable $e) {
                set_flash('Gagal menghapus data anabul. Coba lagi nanti.', 'error');
            }
        }
        header('Location: dashboard.php?tab=pets');
        exit;
    }

    // B. Ubah status ketersediaan hewan (Tersedia <-> Diadopsi)
    if ($action === 'toggle_pet_status') {
        $petId     = (int) ($_POST['pet_id'] ?? 0);
        $newStatus = ($_POST['status'] ?? '') === 'Diadopsi' ? 'Diadopsi' : 'Tersedia';
        if ($petId > 0) {
            try {
                $stmt = $conn->prepare("UPDATE pets SET status = ? WHERE id = ?");
                $stmt->bind_param('si', $newStatus, $petId);
                $stmt->execute();
                $stmt->close();
                set_flash("Status anabul berhasil diperbarui menjadi \"{$newStatus}\".");
            } catch (Throwable $e) {
                set_flash('Gagal memperbarui status anabul.', 'error');
            }
        }
        header('Location: dashboard.php?tab=pets');
        exit;
    }

    // C. Verifikasi pengajuan adopsi (Disetujui / Ditolak)
    if ($action === 'update_app_status') {
        $appId     = (int) ($_POST['app_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        if ($appId > 0 && in_array($newStatus, ['Disetujui', 'Ditolak'], true)) {
            try {
                $stmt = $conn->prepare("UPDATE applications SET status = ? WHERE id = ?");
                $stmt->bind_param('si', $newStatus, $appId);
                $stmt->execute();
                $stmt->close();

                // Jika disetujui, otomatis tandai hewan terkait sebagai "Diadopsi"
                if ($newStatus === 'Disetujui') {
                    $stmtPet = $conn->prepare("SELECT pet_id FROM applications WHERE id = ? LIMIT 1");
                    $stmtPet->bind_param('i', $appId);
                    $stmtPet->execute();
                    $appRow = $stmtPet->get_result()->fetch_assoc();
                    $stmtPet->close();

                    if (!empty($appRow['pet_id'])) {
                        $pid = (int) $appRow['pet_id'];
                        $stmtUpdPet = $conn->prepare("UPDATE pets SET status = 'Diadopsi' WHERE id = ?");
                        $stmtUpdPet->bind_param('i', $pid);
                        $stmtUpdPet->execute();
                        $stmtUpdPet->close();
                    }
                }

                set_flash("Pengajuan adopsi diperbarui menjadi \"{$newStatus}\".");
            } catch (Throwable $e) {
                set_flash('Gagal memperbarui status pengajuan adopsi.', 'error');
            }
        }
        header('Location: dashboard.php?tab=apps');
        exit;
    }

    // D. Update status laporan rescue (Tim Meluncur / Selesai)
    if ($action === 'update_rescue_status') {
        $rescueId  = (int) ($_POST['rescue_id'] ?? 0);
        $newStatus = $_POST['status'] ?? '';
        if ($rescueId > 0 && in_array($newStatus, ['Tim Meluncur', 'Selesai'], true)) {
            try {
                $stmt = $conn->prepare("UPDATE rescue_reports SET status = ? WHERE id = ?");
                $stmt->bind_param('si', $newStatus, $rescueId);
                $stmt->execute();
                $stmt->close();
                set_flash("Status laporan rescue diperbarui menjadi \"{$newStatus}\".");
            } catch (Throwable $e) {
                set_flash('Gagal memperbarui status laporan rescue.', 'error');
            }
        }
        header('Location: dashboard.php?tab=rescues');
        exit;
    }

    // E. Update status pendaftar foster (Aktif / Menunggu)
    if ($action === 'update_foster_status') {
        $fosterId  = (int) ($_POST['foster_id'] ?? 0);
        $newStatus = ($_POST['status'] ?? '') === 'Aktif' ? 'Aktif' : 'Menunggu';
        if ($fosterId > 0) {
            try {
                $stmt = $conn->prepare("UPDATE fosters SET status = ? WHERE id = ?");
                $stmt->bind_param('si', $newStatus, $fosterId);
                $stmt->execute();
                $stmt->close();
                set_flash("Status relawan foster diperbarui menjadi \"{$newStatus}\".");
            } catch (Throwable $e) {
                set_flash('Gagal memperbarui status foster.', 'error');
            }
        }
        header('Location: dashboard.php?tab=fosters');
        exit;
    }

    header('Location: dashboard.php?tab=' . urlencode($redirectTab));
    exit;
}

/* ==========================================================
   2. AMBIL DATA & STATISTIK DARI MYSQL
   ========================================================== */
$petsList    = [];
$appsList    = [];
$rescuesList = [];
$fostersList = [];

$stats = [
    'pets_available'  => 0,
    'pets_total'      => 0,
    'apps_pending'    => 0,
    'rescues_active'  => 0,
    'fosters_total'   => 0,
];

try {
    $resPets = $conn->query("SELECT * FROM pets ORDER BY id DESC");
    while ($row = $resPets->fetch_assoc()) {
        $petsList[] = $row;
        $stats['pets_total']++;
        if ($row['status'] === 'Tersedia') {
            $stats['pets_available']++;
        }
    }

    $resApps = $conn->query("SELECT * FROM applications ORDER BY created_at DESC");
    while ($row = $resApps->fetch_assoc()) {
        $appsList[] = $row;
        if ($row['status'] === 'Menunggu') {
            $stats['apps_pending']++;
        }
    }

    $resRescues = $conn->query("SELECT * FROM rescue_reports ORDER BY created_at DESC");
    while ($row = $resRescues->fetch_assoc()) {
        $rescuesList[] = $row;
        if ($row['status'] !== 'Selesai') {
            $stats['rescues_active']++;
        }
    }

    $resFosters = $conn->query("SELECT * FROM fosters ORDER BY created_at DESC");
    while ($row = $resFosters->fetch_assoc()) {
        $fostersList[] = $row;
        $stats['fosters_total']++;
    }
} catch (Throwable $e) {
    set_flash('Sebagian data gagal dimuat dari database.', 'error');
}

$adminName = $_SESSION['admin_name'] ?? 'Admin PawHome';
$flash     = get_flash();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — PawHome</title>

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
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="min-h-screen flex flex-col">

    <!-- ==========================================
         FLOATING ADMIN NAVBAR
         ========================================== -->
    <header class="fixed top-4 inset-x-0 z-50 px-3 sm:px-6 lg:px-8 pointer-events-none">
        <nav class="max-w-[1380px] mx-auto liquid-glass rounded-full px-3 sm:px-5 py-2.5 flex items-center justify-between gap-2 pointer-events-auto">
            <a href="dashboard.php" class="flex items-center gap-2.5 pl-1 pr-2 group">
                <div class="w-9 h-9 rounded-full bg-accent text-white flex items-center justify-center shadow-md shadow-[#D47A42]/30 group-hover:scale-105 transition-transform">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="7.5" cy="8.5" r="2"/>
                        <circle cx="12" cy="6.5" r="2.1"/>
                        <circle cx="16.5" cy="8.5" r="2"/>
                        <circle cx="19" cy="12.5" r="1.7"/>
                        <path d="M12 10.5c-3.1 0-5.4 2.5-5.4 5.1 0 1.8 1.3 2.9 3 2.9 1 0 1.7-.4 2.4-.4s1.4.4 2.4.4c1.7 0 3-1.1 3-2.9 0-2.6-2.3-5.1-5.4-5.1z"/>
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="font-heading font-extrabold text-base sm:text-lg tracking-tight text-main block">Paw<span class="text-accent">Home</span></span>
                    <span class="text-[10px] font-heading font-bold uppercase tracking-wider text-muted hidden sm:block">Panel Admin</span>
                </div>
            </a>

            <div class="flex items-center gap-2">
                <a href="../index.php"
                    class="btn-press glass-input px-3.5 sm:px-4 py-2 rounded-full text-xs font-heading font-bold text-main hover:text-accent hover:border-[#E58D54] inline-flex items-center gap-1.5">
                    <span>←</span>
                    <span class="hidden sm:inline">Lihat Website</span>
                    <span class="sm:hidden">Web</span>
                </a>

                <a href="login.php?logout=1"
                    class="btn-press px-3.5 sm:px-4 py-2 rounded-full bg-rose-500/15 border border-rose-500/25 text-rose-400 hover:bg-rose-500/25 text-xs font-heading font-bold inline-flex items-center gap-1.5">
                    <span>Keluar</span>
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
         MAIN DASHBOARD CONTENT
         ========================================== -->
    <main class="flex-1 pt-28 sm:pt-32 pb-20 px-4 sm:px-6 lg:px-8 page-enter">
        <div class="max-w-[1380px] mx-auto space-y-8">

            <!-- Top Heading & Primary CTA -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-heading font-bold uppercase tracking-widest text-accent">Halo, <?= e($adminName) ?></p>
                    <h1 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main mt-1">Dashboard PawHome</h1>
                    <p class="text-xs sm:text-sm text-muted mt-1">Kelola katalog hewan, verifikasi pengajuan adopsi, laporan rescue, dan relawan foster.</p>
                </div>
                <a href="tambah_hewan.php"
                    class="btn-press bg-accent text-white font-heading font-bold text-xs sm:text-sm px-6 py-3.5 rounded-full shadow-lg shadow-[#D47A42]/25 inline-flex items-center gap-2 self-start sm:self-auto">
                    <span>+ Tambah Hewan</span>
                </a>
            </div>

            <!-- Summary Stat Cards -->
            <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="liquid-glass rounded-3xl p-5 space-y-1.5">
                    <p class="text-[11px] font-heading font-bold uppercase tracking-wider text-muted">Anabul Tersedia</p>
                    <div class="flex items-baseline gap-2">
                        <span class="font-heading text-3xl font-extrabold text-main tabular-nums"><?= $stats['pets_available'] ?></span>
                        <span class="text-xs text-muted">/ <?= $stats['pets_total'] ?> total</span>
                    </div>
                </div>

                <div class="liquid-glass rounded-3xl p-5 space-y-1.5">
                    <p class="text-[11px] font-heading font-bold uppercase tracking-wider text-muted">Adopsi Menunggu</p>
                    <div class="flex items-baseline gap-2">
                        <span class="font-heading text-3xl font-extrabold text-accent tabular-nums"><?= $stats['apps_pending'] ?></span>
                        <span class="text-xs text-muted">pengajuan</span>
                    </div>
                </div>

                <div class="liquid-glass rounded-3xl p-5 space-y-1.5">
                    <p class="text-[11px] font-heading font-bold uppercase tracking-wider text-muted">Rescue Aktif</p>
                    <div class="flex items-baseline gap-2">
                        <span class="font-heading text-3xl font-extrabold text-amber-400 tabular-nums"><?= $stats['rescues_active'] ?></span>
                        <span class="text-xs text-muted">laporan</span>
                    </div>
                </div>

                <div class="liquid-glass rounded-3xl p-5 space-y-1.5">
                    <p class="text-[11px] font-heading font-bold uppercase tracking-wider text-muted">Relawan Foster</p>
                    <div class="flex items-baseline gap-2">
                        <span class="font-heading text-3xl font-extrabold text-emerald-400 tabular-nums"><?= $stats['fosters_total'] ?></span>
                        <span class="text-xs text-muted">terdaftar</span>
                    </div>
                </div>
            </section>

            <!-- Sliding Pill Tab Switcher (Pindah Tab Halus Tanpa Reload) -->
            <div class="overflow-x-auto no-scrollbar pb-1">
                <div id="adminTabTrack" data-active-tab="<?= e($activeTab) ?>" class="pill-track is-initializing">
                    <div id="adminTabSlider" class="liquid-slider" style="opacity:0;"></div>
                    <button type="button" data-admintab="pets" onclick="switchAdminTab('pets')"
                        class="pill-tab-btn px-5 py-2 text-xs sm:text-sm font-heading <?= $activeTab === 'pets' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                        Data Hewan (<?= count($petsList) ?>)
                    </button>
                    <button type="button" data-admintab="apps" onclick="switchAdminTab('apps')"
                        class="pill-tab-btn px-5 py-2 text-xs sm:text-sm font-heading <?= $activeTab === 'apps' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                        Pengajuan Adopsi (<?= count($appsList) ?>)
                    </button>
                    <button type="button" data-admintab="rescues" onclick="switchAdminTab('rescues')"
                        class="pill-tab-btn px-5 py-2 text-xs sm:text-sm font-heading <?= $activeTab === 'rescues' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                        Laporan Rescue (<?= count($rescuesList) ?>)
                    </button>
                    <button type="button" data-admintab="fosters" onclick="switchAdminTab('fosters')"
                        class="pill-tab-btn px-5 py-2 text-xs sm:text-sm font-heading <?= $activeTab === 'fosters' ? 'font-bold text-white' : 'font-semibold text-muted hover:text-main' ?>">
                        Relawan Foster (<?= count($fostersList) ?>)
                    </button>
                </div>
            </div>

            <!-- ==========================================
                 TAB PANEL CONTENT (SMOOTH CROSS-FADE)
                 ========================================== -->
            <section class="liquid-glass rounded-[28px] p-4 sm:p-6 overflow-x-auto">

                <!-- TAB 1: DATA HEWAN -->
                <div id="admin-panel-pets" class="admin-tab-panel view-panel <?= $activeTab !== 'pets' ? 'hidden-view' : '' ?>">
                    <?php if (empty($petsList)): ?>
                        <div class="py-12 text-center space-y-3">
                            <p class="font-heading font-bold text-base text-main">Belum ada data anabul di katalog.</p>
                            <a href="tambah_hewan.php" class="btn-press inline-flex bg-accent text-white font-heading font-bold text-xs px-5 py-2.5 rounded-full">
                                + Tambah Hewan Pertama
                            </a>
                        </div>
                    <?php else: ?>
                        <table class="w-full text-left border-collapse text-xs sm:text-sm min-w-[760px]">
                            <thead>
                                <tr class="border-b border-[var(--glass-border-subtle)] text-muted text-[11px] font-heading uppercase tracking-wider">
                                    <th class="py-3.5 px-4">Anabul</th>
                                    <th class="py-3.5 px-4">Jenis & Ras</th>
                                    <th class="py-3.5 px-4">Umur & Gender</th>
                                    <th class="py-3.5 px-4">Medis</th>
                                    <th class="py-3.5 px-4">Status</th>
                                    <th class="py-3.5 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--glass-border-subtle)]">
                                <?php foreach ($petsList as $p):
                                    $isAvail = $p['status'] === 'Tersedia';
                                ?>
                                    <tr class="hover:bg-accent-soft/25 transition-colors">
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-3">
                                                <img src="<?= e(resolve_pet_img($p['img'], '../')) ?>"
                                                     onerror="this.src='https://placehold.co/80x80/2A1E17/E58D54?text=<?= urlencode($p['name']) ?>'"
                                                     alt="<?= e($p['name']) ?>"
                                                     class="w-11 h-11 rounded-xl object-cover shrink-0 border border-[var(--glass-border-subtle)]">
                                                <div class="min-w-0">
                                                    <a href="../detail.php?id=<?= (int) $p['id'] ?>" target="_blank"
                                                        class="font-heading font-bold text-main hover:text-accent transition-colors block truncate">
                                                        <?= e($p['name']) ?>
                                                    </a>
                                                    <span class="text-[11px] text-muted">#<?= (int) $p['id'] ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-muted">
                                            <strong class="text-main font-semibold"><?= e($p['species']) ?></strong> • <?= e($p['breed']) ?>
                                        </td>
                                        <td class="py-3.5 px-4 text-main">
                                            <?= e($p['age']) ?> <span class="text-muted">• <?= e($p['gender']) ?></span>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <div class="flex flex-wrap gap-1">
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $p['vaccinated'] ? 'bg-emerald-500/15 text-emerald-400' : 'glass-input text-muted' ?>">
                                                    <?= $p['vaccinated'] ? 'Vaksin' : 'Belum Vaksin' ?>
                                                </span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold <?= $p['sterilized'] ? 'bg-accent-soft text-accent' : 'glass-input text-muted' ?>">
                                                    <?= $p['sterilized'] ? 'Steril' : 'Belum Steril' ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4">
                                            <form method="POST" action="dashboard.php?tab=pets" class="inline">
                                                <input type="hidden" name="action" value="toggle_pet_status">
                                                <input type="hidden" name="pet_id" value="<?= (int) $p['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $isAvail ? 'Diadopsi' : 'Tersedia' ?>">
                                                <button type="submit" title="Klik untuk ubah status ketersediaan"
                                                    class="btn-press px-3 py-1 rounded-full text-[11px] font-heading font-bold <?= $isAvail ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25' : 'glass-input text-muted' ?>">
                                                    <?= e($p['status']) ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="py-3.5 px-4 text-right">
                                            <div class="inline-flex items-center gap-1.5">
                                                <a href="edit_hewan.php?id=<?= (int) $p['id'] ?>"
                                                    class="btn-press px-3 py-1.5 rounded-xl bg-accent-soft text-accent hover:brightness-110 text-xs font-heading font-bold">
                                                    Edit
                                                </a>
                                                <button type="button"
                                                    onclick='openDeleteConfirm(<?= (int) $p["id"] ?>, <?= json_encode($p["name"], JSON_UNESCAPED_UNICODE) ?>)'
                                                    class="btn-press px-3 py-1.5 rounded-xl bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 text-xs font-heading font-bold">
                                                    Hapus
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>

                <!-- TAB 2: PENGAJUAN ADOPSI -->
                <div id="admin-panel-apps" class="admin-tab-panel view-panel <?= $activeTab !== 'apps' ? 'hidden-view' : '' ?>">
                    <?php if (empty($appsList)): ?>
                        <p class="py-12 text-center text-sm text-muted">Belum ada pengajuan adopsi yang masuk.</p>
                    <?php else: ?>
                        <div class="divide-y divide-[var(--glass-border-subtle)]">
                            <?php foreach ($appsList as $a):
                                $statusBadge = $a['status'] === 'Disetujui'
                                    ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25'
                                    : ($a['status'] === 'Ditolak'
                                        ? 'bg-rose-500/15 text-rose-400 border border-rose-500/25'
                                        : 'bg-accent-soft text-accent border border-[#E58D54]/25');
                            ?>
                                <div class="py-4 px-2 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                    <div class="space-y-1.5 max-w-2xl">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-heading font-bold text-sm sm:text-base text-main"><?= e($a['adopter']) ?></span>
                                            <span class="text-xs text-muted">→ Adopsi <strong class="text-accent"><?= e($a['pet_name']) ?></strong></span>
                                            <span class="text-[11px] text-muted">• <?= e(time_ago_id($a['created_at'])) ?></span>
                                        </div>
                                        <p class="text-xs text-muted">
                                            WhatsApp: <strong class="text-main font-medium"><?= e($a['phone']) ?></strong>
                                            • Hunian: <strong class="text-main font-medium"><?= e($a['residence']) ?></strong>
                                        </p>
                                        <?php if (!empty($a['reason'])): ?>
                                            <p class="text-xs text-muted leading-relaxed pl-3 border-l-2 border-[#E58D54]/50">
                                                <?= e($a['reason']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <span class="px-3 py-1 rounded-full text-xs font-heading font-bold <?= $statusBadge ?>">
                                            <?= e($a['status']) ?>
                                        </span>
                                        <?php if ($a['status'] === 'Menunggu'): ?>
                                            <form method="POST" action="dashboard.php?tab=apps" class="inline">
                                                <input type="hidden" name="action" value="update_app_status">
                                                <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                                                <input type="hidden" name="status" value="Disetujui">
                                                <button type="submit" class="btn-press px-3.5 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-400 hover:bg-emerald-500/30 text-xs font-heading font-bold">
                                                    Setujui
                                                </button>
                                            </form>
                                            <form method="POST" action="dashboard.php?tab=apps" class="inline">
                                                <input type="hidden" name="action" value="update_app_status">
                                                <input type="hidden" name="app_id" value="<?= (int) $a['id'] ?>">
                                                <input type="hidden" name="status" value="Ditolak">
                                                <button type="submit" class="btn-press px-3.5 py-1.5 rounded-xl bg-rose-500/15 text-rose-400 hover:bg-rose-500/25 text-xs font-heading font-bold">
                                                    Tolak
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 3: LAPORAN RESCUE -->
                <div id="admin-panel-rescues" class="admin-tab-panel view-panel <?= $activeTab !== 'rescues' ? 'hidden-view' : '' ?>">
                    <?php if (empty($rescuesList)): ?>
                        <p class="py-12 text-center text-sm text-muted">Belum ada laporan rescue yang masuk.</p>
                    <?php else: ?>
                        <div class="divide-y divide-[var(--glass-border-subtle)]">
                            <?php foreach ($rescuesList as $r):
                                $rBadge = $r['status'] === 'Selesai'
                                    ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25'
                                    : ($r['status'] === 'Tim Meluncur'
                                        ? 'bg-amber-500/15 text-amber-400 border border-amber-500/25'
                                        : 'bg-accent-soft text-accent border border-[#E58D54]/25');
                            ?>
                                <div class="py-4 px-2 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                    <div class="space-y-1.5 max-w-2xl">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="px-2.5 py-0.5 rounded-full glass-input text-[11px] font-heading font-bold text-main"><?= e($r['species']) ?></span>
                                            <span class="font-heading font-bold text-sm text-main"><?= e($r['condition_label']) ?></span>
                                            <span class="text-xs text-accent font-semibold">• <?= e($r['location']) ?></span>
                                        </div>
                                        <p class="text-xs text-muted leading-relaxed"><?= e($r['notes']) ?></p>
                                        <p class="text-[11px] text-muted">
                                            Pelapor: <strong class="text-main"><?= e($r['reporter']) ?></strong> (<?= e($r['phone']) ?>) • <?= e(time_ago_id($r['created_at'])) ?>
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        <span class="px-3 py-1 rounded-full text-xs font-heading font-bold <?= $rBadge ?>">
                                            <?= e($r['status']) ?>
                                        </span>
                                        <?php if ($r['status'] === 'Menunggu'): ?>
                                            <form method="POST" action="dashboard.php?tab=rescues" class="inline">
                                                <input type="hidden" name="action" value="update_rescue_status">
                                                <input type="hidden" name="rescue_id" value="<?= (int) $r['id'] ?>">
                                                <input type="hidden" name="status" value="Tim Meluncur">
                                                <button type="submit" class="btn-press px-3.5 py-1.5 rounded-xl bg-amber-500/20 text-amber-400 hover:bg-amber-500/30 text-xs font-heading font-bold">
                                                    Kirim Tim
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <?php if ($r['status'] !== 'Selesai'): ?>
                                            <form method="POST" action="dashboard.php?tab=rescues" class="inline">
                                                <input type="hidden" name="action" value="update_rescue_status">
                                                <input type="hidden" name="rescue_id" value="<?= (int) $r['id'] ?>">
                                                <input type="hidden" name="status" value="Selesai">
                                                <button type="submit" class="btn-press px-3.5 py-1.5 rounded-xl bg-emerald-500/20 text-emerald-400 hover:bg-emerald-500/30 text-xs font-heading font-bold">
                                                    Tandai Selesai
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TAB 4: RELAWAN FOSTER -->
                <div id="admin-panel-fosters" class="admin-tab-panel view-panel <?= $activeTab !== 'fosters' ? 'hidden-view' : '' ?>">
                    <?php if (empty($fostersList)): ?>
                        <p class="py-12 text-center text-sm text-muted">Belum ada pendaftaran relawan foster.</p>
                    <?php else: ?>
                        <div class="divide-y divide-[var(--glass-border-subtle)]">
                            <?php foreach ($fostersList as $f):
                                $isAktif = $f['status'] === 'Aktif';
                            ?>
                                <div class="py-4 px-2 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-heading font-bold text-sm sm:text-base text-main"><?= e($f['name']) ?></span>
                                            <span class="text-xs text-muted">• <?= e(time_ago_id($f['created_at'])) ?></span>
                                        </div>
                                        <p class="text-xs text-muted">
                                            WhatsApp: <strong class="text-main"><?= e($f['phone']) ?></strong> • Area: <strong class="text-accent"><?= e($f['area']) ?></strong>
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span class="px-3 py-1 rounded-full text-xs font-heading font-bold <?= $isAktif ? 'bg-emerald-500/15 text-emerald-400 border border-emerald-500/25' : 'bg-accent-soft text-accent border border-[#E58D54]/25' ?>">
                                            <?= e($f['status']) ?>
                                        </span>
                                        <form method="POST" action="dashboard.php?tab=fosters" class="inline">
                                            <input type="hidden" name="action" value="update_foster_status">
                                            <input type="hidden" name="foster_id" value="<?= (int) $f['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $isAktif ? 'Menunggu' : 'Aktif' ?>">
                                            <button type="submit" class="btn-press px-3.5 py-1.5 rounded-xl glass-input text-main hover:text-accent text-xs font-heading font-bold">
                                                <?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- ==========================================
         MODAL KONFIRMASI HAPUS ANABUL
         ========================================== -->
    <div id="deleteConfirmModal" class="modal-backdrop fixed inset-0 z-50 bg-black/65 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeModalOnBackdrop(event, 'deleteConfirmModal')">
        <div class="modal-panel liquid-glass-strong rounded-3xl max-w-md w-full p-6 sm:p-7 space-y-5 relative">
            <button type="button" onclick="closeModal('deleteConfirmModal')" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full glass-input flex items-center justify-center text-muted hover:text-main">✕</button>
            <div class="space-y-2 pr-6">
                <span class="text-[11px] font-heading font-bold uppercase tracking-widest text-rose-400">Konfirmasi Hapus</span>
                <h3 class="font-heading font-extrabold text-xl text-main">Hapus <span id="deletePetName" class="text-accent">Anabul</span>?</h3>
                <p class="text-xs sm:text-sm text-muted leading-relaxed">
                    Data anabul ini akan dihapus permanen dari katalog PawHome dan tidak bisa dikembalikan.
                </p>
            </div>
            <form method="POST" action="dashboard.php?tab=pets" class="flex items-center justify-end gap-2.5 pt-2">
                <input type="hidden" name="action" value="delete_pet">
                <input type="hidden" id="deletePetIdInput" name="pet_id" value="">
                <button type="button" onclick="closeModal('deleteConfirmModal')"
                    class="btn-press glass-input px-5 py-2.5 rounded-2xl text-xs font-heading font-bold text-main">
                    Batal
                </button>
                <button type="submit"
                    class="btn-press px-5 py-2.5 rounded-2xl bg-rose-500 text-white hover:bg-rose-600 text-xs font-heading font-bold shadow-lg shadow-rose-500/25">
                    Ya, Hapus Data
                </button>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 liquid-glass-strong px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-semibold text-main shadow-2xl translate-y-20 opacity-0 pointer-events-none transition-all duration-300"></div>

    <script>
        window.PAWHOME_FLASH = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="../assets/js/app.js"></script>
</body>
</html>