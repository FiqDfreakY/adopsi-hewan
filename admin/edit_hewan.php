<?php
/**
 * ==========================================================
 * PAWHOME — EDIT DATA HEWAN (ADMIN)
 * Lokasi file: admin/edit_hewan.php
 * Proyek Pemrograman Web Dasar
 * ==========================================================
 */

require_once __DIR__ . '/../koneksi.php';

// Wajib login sebagai admin sebelum mengakses halaman ini
require_admin();

$petId = isset($_GET['id']) ? (int) $_GET['id'] : (int) ($_POST['pet_id'] ?? 0);

if ($petId <= 0) {
    set_flash('ID anabul tidak valid.', 'error');
    header('Location: dashboard.php?tab=pets');
    exit;
}

/* ==========================================================
   1. AMBIL DATA HEWAN SAAT INI DARI MYSQL
   ========================================================== */
$pet = null;
try {
    $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? LIMIT 1");
    $stmt->bind_param('i', $petId);
    $stmt->execute();
    $pet = $stmt->get_result()->fetch_assoc() ?: null;
    $stmt->close();
} catch (Throwable $e) {
    $pet = null;
}

if (!$pet) {
    set_flash('Data anabul tidak ditemukan di database.', 'error');
    header('Location: dashboard.php?tab=pets');
    exit;
}

$errorMsg = '';
$currentImgRaw = (string) ($pet['img'] ?? '');
$form = [
    'name'       => (string) $pet['name'],
    'species'    => (string) $pet['species'],
    'breed'      => (string) $pet['breed'],
    'age'        => (string) $pet['age'],
    'gender'     => (string) $pet['gender'],
    'vaccinated' => (int) $pet['vaccinated'],
    'sterilized' => (int) $pet['sterilized'],
    'tags'       => (string) $pet['tags'],
    'bio'        => (string) $pet['bio'],
    'img_url'    => preg_match('/^https?:\/\//i', $currentImgRaw) ? $currentImgRaw : '',
    'status'     => (string) $pet['status'],
];

/* ==========================================================
   2. PROSES SUBMIT UPDATE DATA HEWAN (POST -> MYSQL)
   ========================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name']       = trim($_POST['name'] ?? '');
    $form['species']    = ($_POST['species'] ?? 'Kucing') === 'Anjing' ? 'Anjing' : 'Kucing';
    $form['breed']      = trim($_POST['breed'] ?? '');
    $form['age']        = trim($_POST['age'] ?? '');
    $form['gender']     = ($_POST['gender'] ?? 'Betina') === 'Jantan' ? 'Jantan' : 'Betina';
    $form['vaccinated'] = isset($_POST['vaccinated']) ? 1 : 0;
    $form['sterilized'] = isset($_POST['sterilized']) ? 1 : 0;
    $form['tags']       = trim($_POST['tags'] ?? '');
    $form['bio']        = trim($_POST['bio'] ?? '');
    $form['img_url']    = trim($_POST['img_url'] ?? '');
    $form['status']     = ($_POST['status'] ?? 'Tersedia') === 'Diadopsi' ? 'Diadopsi' : 'Tersedia';

    // Rapikan tag agar dipisahkan koma tanpa spasi berlebih
    $cleanTags = implode(',', array_values(array_filter(array_map('trim', explode(',', $form['tags'])))));

    if ($form['name'] === '' || $form['breed'] === '' || $form['age'] === '' || $form['bio'] === '') {
        $errorMsg = 'Nama anabul, ras, umur, dan deskripsi profil wajib diisi.';
    } else {
        $finalImgPath = $currentImgRaw;
        $imgReplaced  = false;

        // Prioritas 1: Admin mengunggah file foto baru ke assets/img/
        if (isset($_FILES['pet_img_file']) && ($_FILES['pet_img_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = upload_pet_image($_FILES['pet_img_file'], __DIR__ . '/../assets/img');
            if (!$upload['ok']) {
                $errorMsg = $upload['error'];
            } else {
                $finalImgPath = $upload['path'];
                $imgReplaced  = true;
            }
        }
        // Prioritas 2: Admin mengisi atau mengganti URL foto eksternal
        elseif ($form['img_url'] !== '' && $form['img_url'] !== $currentImgRaw) {
            if (filter_var($form['img_url'], FILTER_VALIDATE_URL)) {
                $finalImgPath = $form['img_url'];
                $imgReplaced  = true;
            } else {
                $errorMsg = 'Format URL gambar tidak valid. Awali dengan https:// atau unggah file foto.';
            }
        }

        if ($errorMsg === '') {
            try {
                $stmt = $conn->prepare(
                    "UPDATE pets
                     SET name = ?, species = ?, breed = ?, age = ?, gender = ?,
                         vaccinated = ?, sterilized = ?, tags = ?, bio = ?, img = ?, status = ?
                     WHERE id = ?"
                );
                $stmt->bind_param(
                    'sssssiissssi',
                    $form['name'],
                    $form['species'],
                    $form['breed'],
                    $form['age'],
                    $form['gender'],
                    $form['vaccinated'],
                    $form['sterilized'],
                    $cleanTags,
                    $form['bio'],
                    $finalImgPath,
                    $form['status'],
                    $petId
                );
                $stmt->execute();
                $stmt->close();

                // Bersihkan foto lama lokal di assets/img/ jika foto baru berhasil menggantikannya
                if ($imgReplaced && str_starts_with($currentImgRaw, 'assets/img/') && $currentImgRaw !== $finalImgPath) {
                    $oldFullPath = realpath(__DIR__ . '/../' . $currentImgRaw);
                    $imgRoot     = realpath(__DIR__ . '/../assets/img');
                    if ($oldFullPath && $imgRoot && str_starts_with($oldFullPath, $imgRoot) && is_file($oldFullPath)) {
                        @unlink($oldFullPath);
                    }
                }

                set_flash('Perubahan data "' . $form['name'] . '" berhasil disimpan!');
                header('Location: dashboard.php?tab=pets');
                exit;
            } catch (Throwable $e) {
                $errorMsg = 'Gagal memperbarui data anabul di database. Silakan coba lagi.';
            }
        }
    }
}

$previewImgSrc = $form['img_url'] !== ''
    ? $form['img_url']
    : resolve_pet_img($currentImgRaw, '../');

$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit <?= e($pet['name']) ?> — Panel Admin PawHome</title>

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
                <a href="dashboard.php?tab=pets"
                    class="btn-press glass-input px-3.5 sm:px-4 py-2 rounded-full text-xs font-heading font-bold text-main hover:text-accent hover:border-[#E58D54] inline-flex items-center gap-1.5">
                    <span>←</span>
                    <span>Kembali ke Dashboard</span>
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
         MAIN EDIT FORM CONTENT
         ========================================== -->
    <main class="flex-1 pt-28 sm:pt-32 pb-20 px-4 sm:px-6 lg:px-8 page-enter">
        <div class="max-w-5xl mx-auto space-y-6">

            <!-- Page Heading -->
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                <div class="space-y-1">
                    <span class="text-xs font-heading font-bold uppercase tracking-widest text-accent">Edit Profil #<?= (int) $pet['id'] ?></span>
                    <h1 class="font-heading text-3xl sm:text-4xl font-extrabold tracking-tight text-main">
                        Edit Data <?= e($pet['name']) ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-muted">Perbarui informasi profil, status medis, ketersediaan, atau ganti foto anabul.</p>
                </div>
                <a href="../detail.php?id=<?= (int) $pet['id'] ?>" target="_blank"
                    class="btn-press glass-input px-4 py-2 rounded-full text-xs font-heading font-bold text-main hover:text-accent self-start sm:self-auto">
                    Lihat Halaman Publik ↗
                </a>
            </div>

            <!-- Error Alert -->
            <?php if ($errorMsg !== ''): ?>
                <div role="alert" class="rounded-2xl px-5 py-3.5 bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs sm:text-sm font-medium flex items-start gap-2.5">
                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="9"/>
                        <path stroke-linecap="round" d="M12 8v4m0 4h.01"/>
                    </svg>
                    <span><?= e($errorMsg) ?></span>
                </div>
            <?php endif; ?>

            <!-- Form Card (2 Columns: Fields Left, Live Photo Preview Right) -->
            <form method="POST" action="edit_hewan.php?id=<?= (int) $pet['id'] ?>" enctype="multipart/form-data"
                class="liquid-glass rounded-[32px] p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <input type="hidden" name="pet_id" value="<?= (int) $pet['id'] ?>">

                <!-- Left Column: Main Pet Spec Inputs -->
                <div class="lg:col-span-7 space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="petName" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Nama Anabul *</label>
                            <input id="petName" name="name" type="text" required value="<?= e($form['name']) ?>"
                                placeholder="Misal: Mochi"
                                class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                        </div>
                        <div>
                            <label for="petSpecies" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Jenis Hewan *</label>
                            <select id="petSpecies" name="species" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                <option value="Kucing" <?= $form['species'] === 'Kucing' ? 'selected' : '' ?>>Kucing</option>
                                <option value="Anjing" <?= $form['species'] === 'Anjing' ? 'selected' : '' ?>>Anjing</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="petBreed" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Ras *</label>
                            <input id="petBreed" name="breed" type="text" required value="<?= e($form['breed']) ?>"
                                placeholder="Misal: Domestik Calico"
                                class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                        </div>
                        <div>
                            <label for="petAge" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Umur *</label>
                            <input id="petAge" name="age" type="text" required value="<?= e($form['age']) ?>"
                                placeholder="Misal: 8 Bulan"
                                class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="petGender" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Gender</label>
                            <select id="petGender" name="gender" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                <option value="Betina" <?= $form['gender'] === 'Betina' ? 'selected' : '' ?>>Betina</option>
                                <option value="Jantan" <?= $form['gender'] === 'Jantan' ? 'selected' : '' ?>>Jantan</option>
                            </select>
                        </div>
                        <div>
                            <label for="petStatus" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Status Ketersediaan</label>
                            <select id="petStatus" name="status" class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                                <option value="Tersedia" <?= $form['status'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                                <option value="Diadopsi" <?= $form['status'] === 'Diadopsi' ? 'selected' : '' ?>>Diadopsi</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="petTags" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Tag Kepribadian (pisahkan dengan koma)</label>
                        <input id="petTags" name="tags" type="text" value="<?= e($form['tags']) ?>"
                            placeholder="Misal: Manja, Kalem, CocokDiKos"
                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm">
                        <p class="text-[11px] text-muted mt-1.5">Tag membantu fitur pencarian dan Quiz Jodoh Anabul mencocokkan profil.</p>
                    </div>

                    <div>
                        <label for="petBio" class="block text-xs font-heading font-bold uppercase tracking-wider text-muted mb-1.5">Cerita & Deskripsi Singkat *</label>
                        <textarea id="petBio" name="bio" rows="4" required
                            placeholder="Ceritakan kebiasaan, sifat, dan hal favorit anabul ini..."
                            class="glass-input w-full px-4 py-3 rounded-2xl text-sm"><?= e($form['bio']) ?></textarea>
                    </div>

                    <!-- Medical Checkboxes -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="glass-input rounded-2xl p-4 flex items-center justify-between gap-3 cursor-pointer">
                            <div>
                                <p class="font-heading font-bold text-xs sm:text-sm text-main">Sudah Vaksin</p>
                                <p class="text-[11px] text-muted">Tampilkan lencana vaksinasi</p>
                            </div>
                            <input type="checkbox" name="vaccinated" value="1" <?= $form['vaccinated'] ? 'checked' : '' ?>
                                class="w-5 h-5 accent-[#E58D54] rounded cursor-pointer">
                        </label>

                        <label class="glass-input rounded-2xl p-4 flex items-center justify-between gap-3 cursor-pointer">
                            <div>
                                <p class="font-heading font-bold text-xs sm:text-sm text-main">Sudah Steril</p>
                                <p class="text-[11px] text-muted">Tampilkan lencana sterilisasi</p>
                            </div>
                            <input type="checkbox" name="sterilized" value="1" <?= $form['sterilized'] ? 'checked' : '' ?>
                                class="w-5 h-5 accent-[#E58D54] rounded cursor-pointer">
                        </label>
                    </div>
                </div>

                <!-- Right Column: Photo Upload + Live Preview -->
                <div class="lg:col-span-5 space-y-5">
                    <div class="glass-input rounded-3xl p-4 sm:p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-heading font-bold uppercase tracking-wider text-muted">Foto Saat Ini / Pratinjau</p>
                            <span class="text-[11px] text-accent font-semibold">Opsional diganti</span>
                        </div>

                        <div class="relative h-60 rounded-2xl overflow-hidden border border-[var(--glass-border-subtle)] bg-black/20">
                            <img id="petImgPreview"
                                 src="<?= e($previewImgSrc) ?>"
                                 onerror="this.src='https://placehold.co/600x480/2A1E17/E58D54?text=Preview+Foto'"
                                 alt="Pratinjau Foto <?= e($form['name']) ?>"
                                 class="w-full h-full object-cover object-center">
                        </div>

                        <div class="space-y-3">
                            <div>
                                <label for="petImgFile" class="block text-xs font-semibold text-main mb-1.5">Unggah Foto Baru (Opsional)</label>
                                <input id="petImgFile" name="pet_img_file" type="file" accept=".jpg,.jpeg,.png,.webp"
                                    class="glass-input glass-file-input w-full px-3 py-2.5 rounded-2xl text-xs text-muted">
                                <p class="text-[11px] text-muted mt-1">Biarkan kosong jika tidak ingin mengganti foto yang sekarang.</p>
                            </div>

                            <div class="flex items-center gap-3 text-[11px] text-muted">
                                <span class="flex-1 h-px bg-[var(--glass-border-subtle)]"></span>
                                <span>atau ganti lewat URL</span>
                                <span class="flex-1 h-px bg-[var(--glass-border-subtle)]"></span>
                            </div>

                            <div>
                                <label for="petImgUrl" class="block text-xs font-semibold text-main mb-1.5">Tautan URL Foto</label>
                                <input id="petImgUrl" name="img_url" type="url" value="<?= e($form['img_url']) ?>"
                                    placeholder="https://images.unsplash.com/..."
                                    class="glass-input w-full px-3.5 py-2.5 rounded-2xl text-xs sm:text-sm">
                            </div>
                        </div>
                    </div>

                    <!-- Submit & Cancel Buttons -->
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                        <a href="dashboard.php?tab=pets"
                            class="btn-press glass-input px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-bold text-main text-center">
                            Batal
                        </a>
                        <button type="submit"
                            class="btn-press flex-1 bg-accent text-white font-heading font-bold text-xs sm:text-sm py-3.5 px-6 rounded-2xl shadow-lg shadow-[#D47A42]/25">
                            Simpan Perubahan ✓
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- Toast Notification -->
    <div id="toast" class="fixed bottom-6 right-6 z-50 liquid-glass-strong px-5 py-3.5 rounded-2xl text-xs sm:text-sm font-heading font-semibold text-main shadow-2xl translate-y-20 opacity-0 pointer-events-none transition-all duration-300"></div>

    <script>
        window.PAWHOME_FLASH = <?= json_encode($flash, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="../assets/js/app.js"></script>
</body>
</html>