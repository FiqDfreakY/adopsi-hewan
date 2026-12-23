/**
 * ==========================================================
 * PAWHOME — SCRIPT INTERAKTIF UTAMA
 * Simpan ke: assets/js/app.js
 * Digunakan bersama oleh index.php, detail.php, panduan.php,
 * serta seluruh halaman di folder admin/
 * ==========================================================
 */

(() => {
    'use strict';

    /* ==========================================
       1. STATE GLOBAL & DATA DARI PHP
       ========================================== */
    const cardAccents = ['#C98A63', '#D68A8A', '#D9B27C', '#7F8A9E', '#84A394', '#B28BA6'];

    // Data hewan diinjeksikan oleh index.php dari MySQL ke window.PAWHOME_PETS
    const pets = Array.isArray(window.PAWHOME_PETS) ? window.PAWHOME_PETS : [];

    // Muat favorit & pilihan bandingkan dari localStorage agar tidak hilang saat pindah halaman
    const loadStoredIds = (key) => {
        try {
            const raw = localStorage.getItem(key);
            const parsed = JSON.parse(raw || '[]');
            return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
        } catch (_) {
            return [];
        }
    };

    const saveStoredIds = (key, arr) => {
        try {
            localStorage.setItem(key, JSON.stringify(arr));
        } catch (_) {
            // Abaikan jika penyimpanan browser dibatasi
        }
    };

    let favorites = new Set(loadStoredIds('pawhome_favorites'));
    let compareIds = loadStoredIds('pawhome_compare').slice(0, 2);
    let quizState = { species: 'all', home: 'kos', vibe: 'kalem', altIndex: 0 };
    let activeFilter = 'all';
    let activeView = document.body?.dataset?.initialView || 'beranda';
    let calcSpecies = 'Kucing';
    let calcTier = 'menengah';

    /* ==========================================
       2. UTILITAS ESCAPE HTML, FAVICON, TEMA & TOAST
       ========================================== */
    function initFavicon() {
        if (document.querySelector('link[rel*="icon"]')) return;
        const link = document.createElement('link');
        link.rel = 'icon';
        link.type = 'image/svg+xml';
        link.href = 'data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%2064%2064%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22g%22%20x1%3D%220%25%22%20y1%3D%220%25%22%20x2%3D%22100%25%22%20y2%3D%22100%25%22%3E%3Cstop%20offset%3D%220%25%22%20stop-color%3D%22%23EA965E%22%2F%3E%3Cstop%20offset%3D%22100%25%22%20stop-color%3D%22%23D47A42%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Crect%20width%3D%2264%22%20height%3D%2264%22%20rx%3D%2232%22%20fill%3D%22url(%23g)%22%2F%3E%3Cg%20fill%3D%22%23FFFFFF%22%20transform%3D%22translate(8%2C8)%20scale(2)%22%3E%3Ccircle%20cx%3D%227.5%22%20cy%3D%228.5%22%20r%3D%222%22%2F%3E%3Ccircle%20cx%3D%2212%22%20cy%3D%226.5%22%20r%3D%222.1%22%2F%3E%3Ccircle%20cx%3D%2216.5%22%20cy%3D%228.5%22%20r%3D%222%22%2F%3E%3Ccircle%20cx%3D%2219%22%20cy%3D%2212.5%22%20r%3D%221.7%22%2F%3E%3Cpath%20d%3D%22M12%2010.5c-3.1%200-5.4%202.5-5.4%205.1%200%201.8%201.3%202.9%203%202.9%201%200%201.7-.4%202.4-.4s1.4.4%202.4.4c1.7%200%203-1.1%203-2.9%200-2.6-2.3-5.1-5.4-5.1z%22%2F%3E%3C%2Fg%3E%3C%2Fsvg%3E';
        document.head.appendChild(link);
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function applyThemeIcons(isDark) {
        const sun = document.getElementById('iconSun');
        const moon = document.getElementById('iconMoon');
        if (sun) sun.classList.toggle('hidden', !isDark);
        if (moon) moon.classList.toggle('hidden', isDark);
    }

    function initTheme() {
        try {
            const saved = localStorage.getItem('pawhome_theme');
            const isDark = saved ? saved === 'dark' : true;
            document.documentElement.classList.toggle('dark', isDark);
            applyThemeIcons(isDark);
        } catch (_) {
            applyThemeIcons(document.documentElement.classList.contains('dark'));
        }
    }

    function toggleTheme() {
        const isDark = document.documentElement.classList.toggle('dark');
        applyThemeIcons(isDark);
        try {
            localStorage.setItem('pawhome_theme', isDark ? 'dark' : 'light');
        } catch (_) {
            // Abaikan jika localStorage tidak tersedia
        }
    }

    let toastTimer = null;
    function showToast(msg) {
        const el = document.getElementById('toast');
        if (!el) return;
        el.textContent = msg;
        el.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            el.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
        }, 3200);
    }

    /* ==========================================
       3. SLIDING LIQUID PILL & VIEW SWITCHING
       ========================================== */
    function positionSlider(trackId, sliderId, activeSelector, instant = false) {
        const track = document.getElementById(trackId);
        const slider = document.getElementById(sliderId);
        if (!track || !slider) return;
        const activeBtn = track.querySelector(activeSelector);
        if (!activeBtn) {
            slider.style.opacity = '0';
            return;
        }
        const trackRect = track.getBoundingClientRect();
        const btnRect = activeBtn.getBoundingClientRect();
        if (btnRect.width === 0) return;

        const prevTransition = slider.style.transition;
        if (instant) {
            slider.style.transition = 'none';
            track.classList.add('is-initializing');
        } else if (track.classList.contains('is-initializing')) {
            track.classList.remove('is-initializing');
            void slider.offsetWidth;
        }

        const offsetX = Math.round((btnRect.left - trackRect.left - 4) * 100) / 100;
        slider.style.opacity = '1';
        slider.style.width = `${btnRect.width}px`;
        slider.style.transform = `translate3d(${offsetX}px, 0, 0)`;

        if (instant) {
            void slider.offsetWidth;
            slider.style.transition = prevTransition;
            requestAnimationFrame(() => track.classList.remove('is-initializing'));
        }
    }

    function switchView(targetView, skipHistory = false) {
        // Jika tombol navigasi diklik dari halaman selain index.php (mis. panduan.php / detail.php)
        const nextEl = document.getElementById(`view-${targetView}`);
        if (!nextEl) {
            if (targetView === 'panduan') {
                window.location.href = 'panduan.php';
            } else {
                window.location.href = `index.php?view=${encodeURIComponent(targetView)}`;
            }
            return;
        }

        const currentEl = document.getElementById(`view-${activeView}`);
        const isSame = targetView === activeView;
        activeView = targetView;

        // Perbarui tampilan tombol navbar desktop
        const navTrack = document.getElementById('mainNavTrack');
        if (navTrack) navTrack.dataset.activePage = targetView;

        document.querySelectorAll('#mainNavTrack .nav-tab-btn').forEach(btn => {
            const isMatch = btn.dataset.view === targetView;
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('font-bold', isMatch);
            btn.classList.toggle('text-muted', !isMatch);
            btn.classList.toggle('font-semibold', !isMatch);
        });
        positionSlider('mainNavTrack', 'mainNavSlider', `[data-view="${targetView}"]`, isSame);

        // Perbarui tampilan tombol navbar mobile
        document.querySelectorAll('.mobile-nav-btn').forEach(btn => {
            const isMatch = btn.dataset.mobileView === targetView;
            btn.classList.toggle('bg-accent', isMatch);
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('font-bold', isMatch);
            btn.classList.toggle('text-muted', !isMatch);
        });

        // Sinkronkan URL (?view=...) tanpa reload halaman
        if (!skipHistory && window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            if (targetView === 'beranda') {
                url.searchParams.delete('view');
            } else {
                url.searchParams.set('view', targetView);
            }
            window.history.replaceState({}, '', url.toString());
        }

        if (isSame) {
            nextEl.classList.remove('hidden-view');
            return;
        }

        if (currentEl) {
            currentEl.classList.add('view-leaving');
            setTimeout(() => {
                currentEl.classList.add('hidden-view');
                currentEl.classList.remove('view-leaving');

                nextEl.classList.remove('hidden-view');
                nextEl.classList.add('view-entering');
                void nextEl.offsetWidth;
                requestAnimationFrame(() => {
                    nextEl.classList.remove('view-entering');
                });

                if (targetView === 'beranda') {
                    requestAnimationFrame(() => syncQuizSliders(true));
                }
                if (targetView === 'panduan') {
                    requestAnimationFrame(() => {
                        positionSlider('calcSpeciesTrack', 'calcSpeciesSlider', `[data-species="${calcSpecies}"]`, true);
                        positionSlider('calcTierTrack', 'calcTierSlider', `[data-tier="${calcTier}"]`, true);
                        renderCalculator();
                    });
                }
            }, 120);
        } else {
            document.querySelectorAll('.view-panel').forEach(p => p.classList.add('hidden-view'));
            nextEl.classList.remove('hidden-view');
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function handleHeroSearch(e) {
        if (e) e.preventDefault();
        const q = (document.getElementById('heroSearchInput')?.value || '').trim();
        const catalogInput = document.getElementById('searchInput');
        if (catalogInput) catalogInput.value = q;
        selectFilter('all', 'Semua');
        switchView('katalog');
    }

    /* ==========================================
       4. FILTER DROPDOWN & CUSTOM LIQUID SELECT
       ========================================== */
    function toggleFilterDropdown(e) {
        if (e) e.stopPropagation();
        const wrap = document.getElementById('filterDropdownWrap');
        const menu = document.getElementById('filterDropdownMenu');
        const btn = document.getElementById('filterDropdownBtn');
        if (!wrap || !menu || !btn) return;
        const isOpen = menu.classList.toggle('open');
        wrap.classList.toggle('is-open', isOpen);
        btn.setAttribute('aria-expanded', String(isOpen));
    }

    function closeFilterDropdown() {
        const wrap = document.getElementById('filterDropdownWrap');
        const menu = document.getElementById('filterDropdownMenu');
        const btn = document.getElementById('filterDropdownBtn');
        if (!menu || !wrap || !btn) return;
        menu.classList.remove('open');
        wrap.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
    }

    function selectFilter(value, label) {
        activeFilter = value;
        const labelEl = document.getElementById('filterDropdownLabel');
        if (labelEl) labelEl.textContent = label;

        document.querySelectorAll('.filter-opt').forEach(opt => {
            const active = opt.dataset.filter === value;
            opt.classList.toggle('bg-accent', active);
            opt.classList.toggle('text-white', active);
            opt.classList.toggle('font-bold', active);
            opt.classList.toggle('text-main', !active);
            opt.classList.toggle('font-semibold', !active);
        });

        closeFilterDropdown();
        renderPets();
    }

    function resetFilters() {
        const input = document.getElementById('searchInput');
        if (input) input.value = '';
        selectFilter('all', 'Semua');
    }

    /**
     * Mengubah <select class="glass-input"> bawaan browser menjadi
     * Custom Liquid Glass Dropdown agar tidak muncul kotak putih/biru OS
     */
    function enhanceCustomSelects(root = document, forceDropup = false) {
        root.querySelectorAll('select.glass-input:not([data-enhanced="true"])').forEach(selectEl => {
            selectEl.dataset.enhanced = 'true';
            selectEl.classList.add('hidden');

            const isDropup = forceDropup || selectEl.dataset.dropup === 'true';
            const wrap = document.createElement('div');
            wrap.className = 'custom-select-wrap relative w-full';
            selectEl.parentNode.insertBefore(wrap, selectEl);
            wrap.appendChild(selectEl);

            const isCompact = selectEl.classList.contains('rounded-xl');
            const radiusClass = isCompact ? 'rounded-xl px-3.5 py-2.5' : 'rounded-2xl px-4 py-3';

            const trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.setAttribute('aria-haspopup', 'listbox');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.className = `custom-select-trigger btn-press glass-input w-full ${radiusClass} text-sm text-left flex items-center justify-between gap-2 cursor-pointer`;

            const labelSpan = document.createElement('span');
            labelSpan.className = 'truncate text-main font-medium';
            labelSpan.textContent = selectEl.options[selectEl.selectedIndex]?.text || '';

            const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            chevron.setAttribute('class', 'custom-select-chevron w-4 h-4 text-muted shrink-0');
            chevron.setAttribute('fill', 'none');
            chevron.setAttribute('stroke', 'currentColor');
            chevron.setAttribute('stroke-width', '2.2');
            chevron.setAttribute('viewBox', '0 0 24 24');
            chevron.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>';

            trigger.appendChild(labelSpan);
            trigger.appendChild(chevron);

            const menu = document.createElement('div');
            menu.setAttribute('role', 'listbox');
            menu.className = `custom-select-menu ${isDropup ? 'dropup bottom-full mb-2' : 'top-full mt-2'} liquid-glass-strong absolute left-0 right-0 w-full rounded-2xl p-1.5 z-50 shadow-2xl space-y-0.5`;

            const renderOptions = () => {
                menu.innerHTML = '';
                Array.from(selectEl.options).forEach(opt => {
                    const isSelected = opt.value === selectEl.value;
                    const optBtn = document.createElement('button');
                    optBtn.type = 'button';
                    optBtn.className = `w-full text-left px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-heading flex items-center justify-between transition-colors ${
                        isSelected ? 'bg-accent text-white font-bold' : 'text-main font-semibold hover:bg-accent-soft'
                    }`;
                    optBtn.textContent = opt.text;
                    optBtn.addEventListener('click', (ev) => {
                        ev.stopPropagation();
                        selectEl.value = opt.value;
                        labelSpan.textContent = opt.text;
                        selectEl.dispatchEvent(new Event('change', { bubbles: true }));
                        wrap.classList.remove('is-open');
                        menu.classList.remove('open');
                        trigger.setAttribute('aria-expanded', 'false');
                        renderOptions();
                    });
                    menu.appendChild(optBtn);
                });
            };

            trigger.addEventListener('click', (ev) => {
                ev.stopPropagation();
                const willOpen = !menu.classList.contains('open');
                document.querySelectorAll('.custom-select-wrap.is-open').forEach(other => {
                    if (other !== wrap) {
                        other.classList.remove('is-open');
                        other.querySelector('.custom-select-menu')?.classList.remove('open');
                        other.querySelector('.custom-select-trigger')?.setAttribute('aria-expanded', 'false');
                    }
                });
                wrap.classList.toggle('is-open', willOpen);
                menu.classList.toggle('open', willOpen);
                trigger.setAttribute('aria-expanded', String(willOpen));
            });

            const parentForm = selectEl.closest('form');
            if (parentForm) {
                parentForm.addEventListener('reset', () => {
                    setTimeout(() => {
                        labelSpan.textContent = selectEl.options[selectEl.selectedIndex]?.text || '';
                        renderOptions();
                    }, 0);
                });
            }

            renderOptions();
            wrap.appendChild(trigger);
            wrap.appendChild(menu);
        });
    }

    document.addEventListener('click', (e) => {
        const wrap = document.getElementById('filterDropdownWrap');
        if (wrap && !wrap.contains(e.target)) closeFilterDropdown();

        document.querySelectorAll('.custom-select-wrap.is-open').forEach(selWrap => {
            if (!selWrap.contains(e.target)) {
                selWrap.classList.remove('is-open');
                selWrap.querySelector('.custom-select-menu')?.classList.remove('open');
                selWrap.querySelector('.custom-select-trigger')?.setAttribute('aria-expanded', 'false');
            }
        });
    });

    /* ==========================================
       5. KATALOG HEWAN & FAVORIT (EDITORIAL CARD)
       ========================================== */
    function updateFavBadge() {
        const badge = document.getElementById('favCountBadge');
        if (badge) badge.textContent = favorites.size;
    }

    function toggleFavorite(petId, e) {
        if (e) e.stopPropagation();
        const id = Number(petId);
        if (favorites.has(id)) {
            favorites.delete(id);
            showToast('Dihapus dari daftar favorit.');
        } else {
            favorites.add(id);
            showToast('Disimpan ke daftar favorit!');
        }
        saveStoredIds('pawhome_favorites', Array.from(favorites));
        updateFavBadge();
        renderPets();
        renderHomePreview();
    }

    function buildPetCardHTML(pet, idx) {
        const accent = cardAccents[idx % cardAccents.length];
        const isFav = favorites.has(Number(pet.id));
        const isCompared = compareIds.includes(Number(pet.id));
        const safeName = escapeHtml(pet.name);
        const safeBreed = escapeHtml(pet.breed);
        const safeAge = escapeHtml(pet.age);
        const safeSpecies = escapeHtml(pet.species);
        const safeGender = escapeHtml(pet.gender);
        const safeImg = escapeHtml(pet.img);
        const tags = Array.isArray(pet.tags) ? pet.tags : [];

        return `
            <article class="pet-card rounded-[28px] overflow-hidden flex flex-col">
                <div class="relative h-60 overflow-hidden">
                    <div class="absolute -top-12 -left-10 w-72 h-72 rounded-full opacity-95" style="background:${accent};"></div>
                    <img src="${safeImg}"
                         onerror="this.src='https://placehold.co/600x480/2A1E17/E58D54?text=${encodeURIComponent(pet.name || 'PawHome')}'"
                         alt="${safeName}"
                         class="relative z-10 w-full h-full object-cover object-center transition-transform duration-500 hover:scale-105"
                         style="mask-image: radial-gradient(circle at 38% 36%, black 66%, rgba(0,0,0,0.88) 100%); -webkit-mask-image: radial-gradient(circle at 38% 36%, black 66%, rgba(0,0,0,0.88) 100%);">
                    <div class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-black/75 via-black/35 to-transparent z-20 pointer-events-none"></div>

                    <div class="absolute top-3.5 right-3.5 z-30 flex items-center gap-2">
                        <button type="button" onclick="toggleCompare(${Number(pet.id)}, event)" title="${isCompared ? 'Hapus dari perbandingan' : 'Bandingkan anabul'}" aria-label="Bandingkan ${safeName}"
                            class="btn-press w-9 h-9 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center text-white/90 ${isCompared ? 'compare-orb-active' : ''}">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-3-3m3 3l-3 3m-1 7H4m0 0l3 3m-3-3l3-3"/>
                            </svg>
                        </button>
                        <button type="button" onclick="toggleFavorite(${Number(pet.id)}, event)" aria-label="Favorit ${safeName}"
                            class="btn-press w-9 h-9 rounded-full bg-black/40 backdrop-blur-md border border-white/20 flex items-center justify-center">
                            <svg class="w-4 h-4 ${isFav ? 'text-[#FF6B81] fill-[#FF6B81]' : 'text-white/90'}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                            </svg>
                        </button>
                    </div>

                    <div class="absolute inset-x-4 bottom-3.5 z-30 flex items-end justify-between gap-2">
                        <div class="min-w-0">
                            <h3 class="font-heading text-xl font-extrabold text-white leading-tight truncate">${safeName}</h3>
                            <p class="text-xs text-white/80 truncate">${safeBreed}</p>
                        </div>
                        <span class="shrink-0 text-xs font-heading font-bold text-white/95 bg-black/35 backdrop-blur-md px-2.5 py-1 rounded-full border border-white/15">${safeAge}</span>
                    </div>
                </div>

                <div class="p-5 flex-1 flex flex-col justify-between space-y-4">
                    <div class="space-y-4">
                        <div>
                            <p class="text-[10px] font-heading font-bold uppercase tracking-widest text-muted mb-2.5">More Info</p>
                            <div class="flex items-center gap-2.5">
                                <span title="Jenis: ${safeSpecies}" class="pet-card-orb w-9 h-9 rounded-full text-white flex items-center justify-center shadow-sm" style="background:${accent};">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="8" cy="9" r="1.8"/><circle cx="12" cy="7.2" r="1.9"/><circle cx="16" cy="9" r="1.8"/><path d="M12 11c-2.6 0-4.5 2-4.5 4.2 0 1.4 1 2.3 2.4 2.3.8 0 1.4-.3 2.1-.3s1.3.3 2.1.3c1.4 0 2.4-.9 2.4-2.3 0-2.2-1.9-4.2-4.5-4.2z"/></svg>
                                </span>
                                <span title="Gender: ${safeGender}" class="pet-card-orb w-9 h-9 rounded-full glass-input text-main flex items-center justify-center text-xs font-bold">
                                    ${pet.gender === 'Betina' ? '♀' : '♂'}
                                </span>
                                <span title="${pet.vaccinated ? 'Sudah Vaksin' : 'Belum Vaksin'}" class="pet-card-orb w-9 h-9 rounded-full glass-input flex items-center justify-center ${pet.vaccinated ? 'text-emerald-400' : 'text-muted'}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <span title="${pet.sterilized ? 'Sudah Steril' : 'Belum Steril'}" class="pet-card-orb w-9 h-9 rounded-full glass-input flex items-center justify-center ${pet.sterilized ? 'text-accent' : 'text-muted'}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                            </div>
                        </div>

                        <div class="pl-3.5 border-l-2 space-y-2" style="border-color:${accent};">
                            <p class="text-[10px] font-heading font-bold uppercase tracking-widest text-main">Profile</p>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <p class="text-[10px] uppercase text-muted">Kesehatan</p>
                                    <p class="font-semibold text-main">${pet.vaccinated ? 'Sudah Vaksin' : 'Belum Vaksin'}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] uppercase text-muted">Sterilisasi</p>
                                    <p class="font-semibold text-main">${pet.sterilized ? 'Sudah Steril' : 'Belum Steril'}</p>
                                </div>
                            </div>
                            <div class="flex flex-wrap gap-1.5 pt-1">
                                ${tags.map(t => `<span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-accent-soft text-accent">#${escapeHtml(t)}</span>`).join('')}
                            </div>
                        </div>
                    </div>

                    <a href="detail.php?id=${Number(pet.id)}"
                        class="btn-press w-full bg-accent text-white font-heading font-bold text-xs sm:text-sm py-3 rounded-2xl shadow-md shadow-[#D47A42]/20 text-center block">
                        Lihat Detail & Adopsi
                    </a>
                </div>
            </article>`;
    }

    function renderHomePreview() {
        const previewGrid = document.getElementById('homePreviewGrid');
        if (!previewGrid) return;
        if (pets.length === 0) {
            previewGrid.innerHTML = `<div class="col-span-full liquid-glass rounded-3xl p-10 text-center text-sm text-muted">Belum ada anabul tersedia di katalog saat ini.</div>`;
            return;
        }
        previewGrid.innerHTML = pets.slice(0, 3).map((pet, idx) => buildPetCardHTML(pet, idx)).join('');
    }

    function renderPets() {
        const grid = document.getElementById('petGrid');
        const emptyState = document.getElementById('emptyState');
        if (!grid || !emptyState) return;

        const q = (document.getElementById('searchInput')?.value || '').trim().toLowerCase();

        const filtered = pets.filter(pet => {
            if (activeFilter === 'Kucing' && pet.species !== 'Kucing') return false;
            if (activeFilter === 'Anjing' && pet.species !== 'Anjing') return false;
            if (activeFilter === 'vaksin' && !pet.vaccinated) return false;
            if (activeFilter === 'favorit' && !favorites.has(Number(pet.id))) return false;

            if (q) {
                const tagsStr = Array.isArray(pet.tags) ? pet.tags.join(' ') : '';
                const hay = `${pet.name} ${pet.breed} ${pet.species} ${tagsStr}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        });

        if (filtered.length === 0) {
            grid.innerHTML = '';
            emptyState.classList.remove('hidden');
            return;
        }

        emptyState.classList.add('hidden');
        grid.innerHTML = filtered.map((pet, idx) => buildPetCardHTML(pet, idx)).join('');
    }

    /* ==========================================
       6. QUIZ "JODOH ANABUL" (3 KLIK MATCHING)
       ========================================== */
    function syncQuizSliders(instant = false) {
        positionSlider('quizSpeciesTrack', 'quizSpeciesSlider', `[data-qspecies="${quizState.species}"]`, instant);
        positionSlider('quizHomeTrack', 'quizHomeSlider', `[data-qhome="${quizState.home}"]`, instant);
        positionSlider('quizVibeTrack', 'quizVibeSlider', `[data-qvibe="${quizState.vibe}"]`, instant);
    }

    function setQuizOption(key, value) {
        if (quizState[key] === value) return;
        quizState[key] = value;
        quizState.altIndex = 0;

        const trackMap = {
            species: { track: 'quizSpeciesTrack', attr: 'qspecies' },
            home: { track: 'quizHomeTrack', attr: 'qhome' },
            vibe: { track: 'quizVibeTrack', attr: 'qvibe' }
        };
        const cfg = trackMap[key];
        if (cfg) {
            document.querySelectorAll(`#${cfg.track} .pill-tab-btn`).forEach(btn => {
                const active = btn.dataset[cfg.attr] === value;
                btn.classList.toggle('text-white', active);
                btn.classList.toggle('font-bold', active);
                btn.classList.toggle('text-muted', !active);
                btn.classList.toggle('font-semibold', !active);
            });
            syncQuizSliders(false);
        }
        renderQuizMatch(true);
    }

    function cycleQuizAlt() {
        quizState.altIndex = (quizState.altIndex + 1) % 3;
        renderQuizMatch(true);
    }

    function computeQuizMatches() {
        const calmWords = ['kalem', 'manja', 'tukangtidur', 'bersih', 'antigalak', 'indoor'];
        const activeWords = ['aktif', 'ceria', 'playful', 'cerdas', 'penjaga'];

        return pets.map(pet => {
            let score = 62;
            const reasons = [];
            const tags = Array.isArray(pet.tags) ? pet.tags : [];
            const tagStr = tags.join(' ').toLowerCase();

            if (quizState.species === 'all') {
                score += 10;
            } else if (pet.species === quizState.species) {
                score += 18;
                reasons.push(`sesuai pilihan ${pet.species.toLowerCase()}`);
            } else {
                score -= 22;
            }

            if (quizState.home === 'kos') {
                if (tagStr.includes('cocokdikos') || tagStr.includes('indoor') || pet.species === 'Kucing') {
                    score += 12;
                    reasons.push('nyaman untuk ruang kos/apartemen');
                } else {
                    score -= 6;
                }
            } else if (quizState.home === 'rumah') {
                score += 10;
                reasons.push('mudah beradaptasi di dalam rumah');
            } else if (quizState.home === 'halaman') {
                if (pet.species === 'Anjing' || activeWords.some(w => tagStr.includes(w))) {
                    score += 13;
                    reasons.push('senang bergerak bebas di halaman');
                } else {
                    score += 8;
                }
            }

            if (quizState.vibe === 'kalem') {
                if (calmWords.some(w => tagStr.includes(w))) {
                    score += 12;
                    reasons.push('berkarakter tenang dan penyayang');
                }
            } else if (quizState.vibe === 'aktif') {
                if (activeWords.some(w => tagStr.includes(w))) {
                    score += 12;
                    reasons.push('punya energi ceria untuk diajak main');
                }
            } else if (quizState.vibe === 'pemula') {
                if (pet.vaccinated) score += 7;
                if (pet.sterilized || tagStr.includes('penurut') || tagStr.includes('antigalak') || tagStr.includes('bersih')) {
                    score += 7;
                    reasons.push('relatif mudah dirawat untuk pemula');
                }
            }

            const pct = Math.max(58, Math.min(98, score));
            const reasonText = reasons.length > 0
                ? `Cocok karena ${reasons.slice(0, 2).join(' dan ')}.`
                : `${pet.name} punya karakter ramah dan siap segera beradaptasi di rumah barumu.`;

            return { pet, pct, reasonText };
        }).sort((a, b) => b.pct - a.pct);
    }

    function renderQuizMatch(animate = false) {
        const container = document.getElementById('quizResultCard');
        if (!container) return;

        if (pets.length === 0) {
            container.innerHTML = `<p class="text-sm text-muted text-center py-8">Belum ada anabul di katalog saat ini.</p>`;
            return;
        }

        const ranked = computeQuizMatches();
        const safeIdx = quizState.altIndex % Math.min(3, ranked.length);
        const match = ranked[safeIdx];
        const pet = match.pet;
        const isCompared = compareIds.includes(Number(pet.id));
        const estMonth = pet.species === 'Kucing' ? 'Rp 385.000/bln' : 'Rp 505.000/bln';
        const tags = Array.isArray(pet.tags) ? pet.tags : [];

        const applyMarkup = () => {
            container.innerHTML = `
                <div class="flex items-center justify-between gap-2 mb-4">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-accent-soft text-accent text-xs font-heading font-extrabold tabular-nums">
                        <span>${match.pct}% Cocok</span>
                        <span class="opacity-60">•</span>
                        <span class="font-semibold">Pilihan #${safeIdx + 1}</span>
                    </div>
                    ${ranked.length > 1 ? `
                        <button type="button" onclick="cycleQuizAlt()" class="btn-press text-xs font-heading font-bold text-muted hover:text-accent inline-flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.6 15A7.5 7.5 0 0019 12.5M18.4 9A7.5 7.5 0 005 11.5"/></svg>
                            <span>Opsi Lain</span>
                        </button>
                    ` : ''}
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-5 items-center">
                    <div class="sm:col-span-5">
                        <div class="relative rounded-2xl overflow-hidden h-48 sm:h-52">
                            <img src="${escapeHtml(pet.img)}" onerror="this.src='https://placehold.co/400x400/2A1E17/E58D54?text=${encodeURIComponent(pet.name)}'"
                                alt="${escapeHtml(pet.name)}" class="w-full h-full object-cover">
                            <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-full bg-black/55 backdrop-blur-md text-[11px] font-heading font-bold text-white border border-white/15">
                                ${escapeHtml(pet.species)} • ${escapeHtml(pet.age)}
                            </span>
                        </div>
                    </div>

                    <div class="sm:col-span-7 space-y-3">
                        <div>
                            <h3 class="font-heading text-2xl font-extrabold text-main leading-tight">${escapeHtml(pet.name)}</h3>
                            <p class="text-xs text-muted mt-0.5">${escapeHtml(pet.breed)} • ${escapeHtml(pet.gender)} • Est. ${estMonth}</p>
                        </div>
                        <p class="text-xs sm:text-sm text-main leading-relaxed">${escapeHtml(match.reasonText)}</p>
                        <div class="flex flex-wrap gap-1.5">
                            ${tags.map(t => `<span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-accent-soft text-accent">#${escapeHtml(t)}</span>`).join('')}
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 pt-2">
                            <a href="detail.php?id=${Number(pet.id)}"
                                class="btn-press flex-1 bg-accent text-white font-heading font-bold text-xs px-4 py-3 rounded-2xl shadow-md shadow-[#D47A42]/20 text-center">
                                Lihat Detail & Adopsi
                            </a>
                            <button type="button" onclick="toggleCompare(${Number(pet.id)}, event)"
                                class="btn-press px-3.5 py-3 rounded-2xl text-xs font-heading font-bold ${isCompared ? 'bg-accent-soft text-accent border border-[#E58D54]/50' : 'glass-input text-main hover:text-accent'}">
                                ${isCompared ? 'Dipilih ✓' : '+ Bandingkan'}
                            </button>
                        </div>
                    </div>
                </div>
            `;
        };

        if (animate) {
            container.classList.add('is-swapping');
            setTimeout(() => {
                applyMarkup();
                requestAnimationFrame(() => container.classList.remove('is-swapping'));
            }, 140);
        } else {
            applyMarkup();
        }
    }

    /* ==========================================
       7. COMPARE MODE (BANDINGKAN 2 ANABUL)
       ========================================== */
    function toggleCompare(petId, e) {
        if (e) e.stopPropagation();
        const id = Number(petId);
        const idx = compareIds.indexOf(id);
        const pet = pets.find(p => Number(p.id) === id);
        if (!pet) return;

        if (idx !== -1) {
            compareIds.splice(idx, 1);
            showToast(`${pet.name} dihapus dari perbandingan.`);
        } else {
            if (compareIds.length >= 2) {
                const removed = pets.find(p => Number(p.id) === compareIds[0]);
                compareIds.shift();
                compareIds.push(id);
                showToast(`Mengganti ${removed ? removed.name : 'pilihan pertama'} dengan ${pet.name}.`);
            } else {
                compareIds.push(id);
                showToast(compareIds.length === 2
                    ? `${pet.name} dipilih! Klik "Bandingkan →" di bawah.`
                    : `${pet.name} masuk perbandingan. Pilih 1 anabul lagi!`);
            }
        }

        saveStoredIds('pawhome_compare', compareIds);
        renderPets();
        renderHomePreview();
        renderQuizMatch(false);
        renderCompareDock();
    }

    function clearCompare() {
        compareIds = [];
        saveStoredIds('pawhome_compare', compareIds);
        renderPets();
        renderHomePreview();
        renderQuizMatch(false);
        renderCompareDock();
    }

    function renderCompareDock() {
        const dock = document.getElementById('compareDock');
        const slotsEl = document.getElementById('compareDockSlots');
        const ctaBtn = document.getElementById('compareDockCta');
        if (!dock || !slotsEl || !ctaBtn) return;

        compareIds = compareIds.filter(id => pets.some(p => Number(p.id) === id));
        saveStoredIds('pawhome_compare', compareIds);

        if (compareIds.length === 0) {
            dock.classList.remove('is-visible');
            return;
        }

        const selectedPets = compareIds.map(id => pets.find(p => Number(p.id) === id)).filter(Boolean);
        const chipsHTML = selectedPets.map(p => `
            <div class="inline-flex items-center gap-2 pl-1.5 pr-3 py-1 rounded-full glass-input shrink-0">
                <img src="${escapeHtml(p.img)}" onerror="this.src='https://placehold.co/64x64/2A1E17/E58D54?text=${encodeURIComponent(p.name)}'"
                    alt="${escapeHtml(p.name)}" class="w-7 h-7 rounded-full object-cover">
                <span class="font-heading font-bold text-xs text-main">${escapeHtml(p.name)}</span>
            </div>
        `).join('');

        const placeholderHTML = selectedPets.length === 1
            ? `<div class="inline-flex items-center px-3 py-1.5 rounded-full border border-dashed border-[var(--glass-border)] text-[11px] text-muted shrink-0">Pilih 1 anabul lagi...</div>`
            : '';

        slotsEl.innerHTML = chipsHTML + placeholderHTML;

        if (selectedPets.length === 2) {
            ctaBtn.disabled = false;
            ctaBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            ctaBtn.textContent = 'Bandingkan (2) →';
        } else {
            ctaBtn.disabled = true;
            ctaBtn.classList.add('opacity-50', 'cursor-not-allowed');
            ctaBtn.textContent = 'Pilih 2 Anabul';
        }

        dock.classList.add('is-visible');
    }

    function openCompareModal() {
        if (compareIds.length < 2) {
            showToast('Pilih 2 anabul terlebih dahulu untuk dibandingkan.');
            return;
        }
        const [petA, petB] = compareIds.map(id => pets.find(p => Number(p.id) === id));
        const body = document.getElementById('compareModalBody');
        if (!petA || !petB || !body) return;

        const estCost = (p) => p.species === 'Kucing' ? 'Rp 385.000 / bln' : 'Rp 505.000 / bln';
        const kosFriendly = (p) => (Array.isArray(p.tags) && p.tags.some(t => /kos|indoor|kalem/i.test(t))) || p.species === 'Kucing'
            ? 'Cocok di kos / indoor'
            : 'Lebih ideal di rumah';

        const renderHeaderCard = (p) => `
            <div class="glass-input rounded-2xl p-3.5 sm:p-4 space-y-3">
                <div class="relative h-36 sm:h-44 rounded-xl overflow-hidden">
                    <img src="${escapeHtml(p.img)}" onerror="this.src='https://placehold.co/400x300/2A1E17/E58D54?text=${encodeURIComponent(p.name)}'"
                        alt="${escapeHtml(p.name)}" class="w-full h-full object-cover">
                    <span class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full bg-black/55 backdrop-blur-md text-[10px] font-heading font-bold text-white">${escapeHtml(p.species)}</span>
                </div>
                <div>
                    <h4 class="font-heading text-lg sm:text-xl font-extrabold text-main">${escapeHtml(p.name)}</h4>
                    <p class="text-xs text-muted">${escapeHtml(p.breed)}</p>
                </div>
                <a href="detail.php?id=${Number(p.id)}"
                    class="btn-press w-full bg-accent text-white font-heading font-bold text-xs py-2.5 rounded-xl text-center block">
                    Pilih ${escapeHtml(p.name)}
                </a>
            </div>`;

        const tagsHtml = (p) => (Array.isArray(p.tags) ? p.tags : [])
            .map(t => `<span class="text-[10px] px-2 py-0.5 rounded-full bg-accent-soft text-accent">#${escapeHtml(t)}</span>`)
            .join('');

        const rows = [
            { label: 'Umur & Gender', valA: `${escapeHtml(petA.age)} • ${escapeHtml(petA.gender)}`, valB: `${escapeHtml(petB.age)} • ${escapeHtml(petB.gender)}` },
            {
                label: 'Status Vaksin',
                valA: `<span class="${petA.vaccinated ? 'text-emerald-400 font-bold' : 'text-muted'}">${petA.vaccinated ? 'Sudah Vaksin' : 'Belum Vaksin'}</span>`,
                valB: `<span class="${petB.vaccinated ? 'text-emerald-400 font-bold' : 'text-muted'}">${petB.vaccinated ? 'Sudah Vaksin' : 'Belum Vaksin'}</span>`
            },
            {
                label: 'Sterilisasi',
                valA: `<span class="${petA.sterilized ? 'text-accent font-bold' : 'text-muted'}">${petA.sterilized ? 'Sudah Steril' : 'Belum Steril'}</span>`,
                valB: `<span class="${petB.sterilized ? 'text-accent font-bold' : 'text-muted'}">${petB.sterilized ? 'Sudah Steril' : 'Belum Steril'}</span>`
            },
            { label: 'Kecocokan Hunian', valA: kosFriendly(petA), valB: kosFriendly(petB) },
            { label: 'Estimasi Biaya', valA: `<span class="font-heading font-bold text-main tabular-nums">${estCost(petA)}</span>`, valB: `<span class="font-heading font-bold text-main tabular-nums">${estCost(petB)}</span>` },
            {
                label: 'Kepribadian',
                valA: `<div class="flex flex-wrap gap-1">${tagsHtml(petA)}</div>`,
                valB: `<div class="flex flex-wrap gap-1">${tagsHtml(petB)}</div>`
            }
        ];

        body.innerHTML = `
            <div class="grid grid-cols-2 gap-3 sm:gap-5 mb-5">
                ${renderHeaderCard(petA)}
                ${renderHeaderCard(petB)}
            </div>
            <div class="glass-input rounded-2xl overflow-hidden divide-y divide-[var(--glass-border-subtle)] text-xs sm:text-sm">
                ${rows.map(r => `
                    <div class="p-3.5 sm:px-5 sm:py-3.5 space-y-1.5">
                        <p class="text-[10px] font-heading font-bold uppercase tracking-widest text-muted">${r.label}</p>
                        <div class="grid grid-cols-2 gap-3 sm:gap-5 text-main">
                            <div>${r.valA}</div>
                            <div>${r.valB}</div>
                        </div>
                    </div>
                `).join('')}
            </div>
        `;

        openModal('compareModal');
    }

    /* ==========================================
       8. KALKULATOR BIAYA & FAQ AUTO-CLOSE
       ========================================== */
    function formatRp(num) {
        return 'Rp ' + Number(num).toLocaleString('id-ID');
    }

    function setCalcSpecies(sp) {
        calcSpecies = sp;
        document.querySelectorAll('#calcSpeciesTrack .pill-tab-btn').forEach(btn => {
            const active = btn.dataset.species === sp;
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('font-bold', active);
            btn.classList.toggle('text-muted', !active);
            btn.classList.toggle('font-semibold', !active);
        });
        positionSlider('calcSpeciesTrack', 'calcSpeciesSlider', `[data-species="${sp}"]`);
        renderCalculator();
    }

    function setCalcTier(tier) {
        calcTier = tier;
        document.querySelectorAll('#calcTierTrack .pill-tab-btn').forEach(btn => {
            const active = btn.dataset.tier === tier;
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('font-bold', active);
            btn.classList.toggle('text-muted', !active);
            btn.classList.toggle('font-semibold', !active);
        });
        positionSlider('calcTierTrack', 'calcTierSlider', `[data-tier="${tier}"]`);
        renderCalculator();
    }

    function setGroomStep(val) {
        const range = document.getElementById('groomRange');
        if (!range) return;
        range.value = String(val);
        renderCalculator();
    }

    let calcAnimFrame = null;
    let displayedCalcTotal = 385000;
    function animateCalcTotal(targetTotal) {
        const monthEl = document.getElementById('calcTotalMonth');
        const yearEl = document.getElementById('calcTotalYear');
        if (!monthEl || !yearEl) return;

        const startVal = displayedCalcTotal;
        const diff = targetTotal - startVal;
        if (diff === 0) {
            monthEl.textContent = formatRp(targetTotal);
            yearEl.textContent = `≈ ${formatRp(targetTotal * 12)} / tahun`;
            return;
        }

        if (calcAnimFrame) cancelAnimationFrame(calcAnimFrame);
        const startTime = performance.now();
        const duration = 320;

        function tick(now) {
            const t = Math.min(1, (now - startTime) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            const current = Math.round(startVal + diff * eased);
            displayedCalcTotal = current;
            monthEl.textContent = formatRp(current);
            yearEl.textContent = `≈ ${formatRp(current * 12)} / tahun`;
            if (t < 1) {
                calcAnimFrame = requestAnimationFrame(tick);
            } else {
                displayedCalcTotal = targetTotal;
            }
        }
        calcAnimFrame = requestAnimationFrame(tick);
    }

    function renderCalculator() {
        const groomRangeEl = document.getElementById('groomRange');
        if (!groomRangeEl) return;

        const foodMap = {
            Kucing: { ekonomis: 110000, menengah: 180000, premium: 320000 },
            Anjing: { ekonomis: 170000, menengah: 290000, premium: 480000 }
        };
        const food = foodMap[calcSpecies][calcTier];
        const supply = calcSpecies === 'Kucing' ? 70000 : 55000;
        const groomFreq = Number(groomRangeEl.value);
        const groomPrice = calcSpecies === 'Kucing' ? 60000 : 85000;
        const groom = groomFreq * groomPrice;
        const vetCheckEl = document.getElementById('vetFundCheck');
        const vet = vetCheckEl && vetCheckEl.checked ? 75000 : 0;
        const total = food + supply + groom + vet;

        const pct = (groomFreq / 3) * 100;
        const fillEl = document.getElementById('groomSliderFill');
        const thumbEl = document.getElementById('groomSliderThumb');
        if (fillEl) fillEl.style.width = `${pct}%`;
        if (thumbEl) thumbEl.style.left = `${pct}%`;

        document.querySelectorAll('.groom-step-btn').forEach(btn => {
            const active = Number(btn.dataset.groomStep) === groomFreq;
            btn.classList.toggle('text-accent', active);
            btn.classList.toggle('font-bold', active);
        });

        const setText = (id, text) => {
            const el = document.getElementById(id);
            if (el) el.textContent = text;
        };

        setText('groomLabel', groomFreq === 0 ? 'Mandiri di rumah' : `${groomFreq}× / bulan`);
        setText('breakSupplyLabel', calcSpecies === 'Kucing' ? 'Pasir & Kebersihan' : 'Snack & Kebersihan');
        setText('breakFood', formatRp(food));
        setText('breakSupply', formatRp(supply));
        setText('breakGroom', formatRp(groom));
        setText('breakVet', formatRp(vet));
        animateCalcTotal(total);
    }

    function toggleFaq(btn) {
        const item = btn.closest('.faq-item');
        if (!item) return;

        const faqList = document.getElementById('faqList');
        const willOpen = !item.classList.contains('open');

        if (faqList) {
            faqList.querySelectorAll('.faq-item.open').forEach(openItem => {
                if (openItem !== item) {
                    openItem.classList.remove('open');
                    const openBtn = openItem.querySelector('button[aria-expanded]');
                    if (openBtn) openBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        item.classList.toggle('open', willOpen);
        btn.setAttribute('aria-expanded', String(willOpen));
    }

    /* ==========================================
       9. TESTIMONIAL CAROUSEL & ROADMAP HOVER
       ========================================== */
    let testimonialScrollRaf = null;
    function scrollTestimonials(direction) {
        const track = document.getElementById('testimonialTrack');
        if (!track) return;

        const firstCard = track.querySelector('article');
        const step = firstCard ? firstCard.getBoundingClientRect().width + 20 : 340;
        const startX = track.scrollLeft;
        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        const targetX = Math.max(0, Math.min(maxScroll, startX + direction * step));

        if (testimonialScrollRaf) cancelAnimationFrame(testimonialScrollRaf);
        const startTime = performance.now();
        const duration = 480;

        function animateScroll(now) {
            const elapsed = now - startTime;
            const progress = Math.min(1, elapsed / duration);
            const eased = 1 - Math.pow(1 - progress, 3);
            track.scrollLeft = startX + (targetX - startX) * eased;
            updateTestimonialProgress();
            if (progress < 1) {
                testimonialScrollRaf = requestAnimationFrame(animateScroll);
            }
        }
        testimonialScrollRaf = requestAnimationFrame(animateScroll);
    }

    function updateTestimonialProgress() {
        const track = document.getElementById('testimonialTrack');
        const bar = document.getElementById('testimonialProgress');
        if (!track) return;

        const maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
        const current = track.scrollLeft;

        if (bar) {
            const ratio = maxScroll > 0 ? current / maxScroll : 1;
            bar.style.width = `${Math.max(25, Math.min(100, 25 + ratio * 75))}%`;
        }

        if (maxScroll <= 4) {
            track.dataset.fade = 'none';
        } else if (current <= 8) {
            track.dataset.fade = 'right';
        } else if (current >= maxScroll - 8) {
            track.dataset.fade = 'left';
        } else {
            track.dataset.fade = 'both';
        }
    }

    function initRoadmapHover() {
        const cards = document.querySelectorAll('.roadmap-card[data-step]');
        const nodes = document.querySelectorAll('.roadmap-node[data-node]');
        if (!cards.length || !nodes.length) return;

        const setHighlight = (step, active) => {
            cards.forEach(c => {
                if (c.dataset.step === step) c.classList.toggle('is-highlighted', active);
            });
            nodes.forEach(n => {
                if (n.dataset.node === step) n.classList.toggle('is-highlighted', active);
            });
        };

        cards.forEach(card => {
            const step = card.dataset.step;
            card.addEventListener('mouseenter', () => setHighlight(step, true));
            card.addEventListener('mouseleave', () => setHighlight(step, false));
        });

        nodes.forEach(node => {
            const step = node.dataset.node;
            node.addEventListener('mouseenter', () => setHighlight(step, true));
            node.addEventListener('mouseleave', () => setHighlight(step, false));
            node.addEventListener('focus', () => setHighlight(step, true));
            node.addEventListener('blur', () => setHighlight(step, false));
        });
    }

    /* ==========================================
       10. INTERACTIVE PLUSH BLACK CAT ("SI KURO")
       ========================================== */
    function initPeekingCatInteraction() {
        const wrap = document.getElementById('peekingCat');
        const svg = document.getElementById('peekingCatSvg');
        const pupilLeft = document.getElementById('catPupilLeft');
        const pupilRight = document.getElementById('catPupilRight');
        const headGroup = document.getElementById('catHeadGroup');
        const bodyGroup = document.getElementById('catBodyGroup');
        const tailGroup = document.getElementById('catTailGroup');
        const earLeft = document.getElementById('catEarLeft');
        const earRight = document.getElementById('catEarRight');
        if (!wrap || !svg || !pupilLeft || !pupilRight) return;

        let pointerX = window.innerWidth * 0.5;
        let pointerY = window.innerHeight * 0.4;
        let hasPointer = false;

        let curPx = 0, curPy = 0;
        let curHeadX = 0, curHeadY = 0, curHeadRot = 0;
        let curPetBlend = 0;
        let isPetting = false;
        let petHoldTimer = null;
        let tailPhase = 0;
        let breathPhase = 0;
        let lastTime = performance.now();

        // Sintesis dengkuran halus via Web Audio API saat si Kuro diklik/dielus
        let audioCtx = null;
        let lastPurrTime = 0;
        const triggerSoftPurr = () => {
            const nowMs = performance.now();
            if (nowMs - lastPurrTime < 1100) return;
            lastPurrTime = nowMs;
            try {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) return;
                if (!audioCtx) audioCtx = new AudioContextClass();
                if (audioCtx.state === 'suspended') audioCtx.resume();

                const t0 = audioCtx.currentTime;
                const osc = audioCtx.createOscillator();
                const lfo = audioCtx.createOscillator();
                const lfoGain = audioCtx.createGain();
                const filter = audioCtx.createBiquadFilter();
                const master = audioCtx.createGain();

                osc.type = 'sawtooth';
                osc.frequency.setValueAtTime(52, t0);
                osc.frequency.linearRampToValueAtTime(46, t0 + 0.85);

                lfo.type = 'sine';
                lfo.frequency.setValueAtTime(24, t0);
                lfoGain.gain.setValueAtTime(0.022, t0);

                filter.type = 'lowpass';
                filter.frequency.setValueAtTime(165, t0);

                master.gain.setValueAtTime(0.0001, t0);
                master.gain.linearRampToValueAtTime(0.045, t0 + 0.16);
                master.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.92);

                lfo.connect(lfoGain);
                lfoGain.connect(master.gain);
                osc.connect(filter);
                filter.connect(master);
                master.connect(audioCtx.destination);

                osc.start(t0);
                lfo.start(t0);
                osc.stop(t0 + 0.95);
                lfo.stop(t0 + 0.95);
            } catch (_) {
                // Abaikan jika browser membatasi Web Audio
            }
        };

        const startPet = () => {
            isPetting = true;
            wrap.classList.add('is-petting');
            clearTimeout(petHoldTimer);
        };

        const scheduleEndPet = (delay = 320) => {
            clearTimeout(petHoldTimer);
            petHoldTimer = setTimeout(() => {
                isPetting = false;
                wrap.classList.remove('is-petting');
            }, delay);
        };

        window.addEventListener('pointermove', (e) => {
            pointerX = e.clientX;
            pointerY = e.clientY;
            hasPointer = true;
        }, { passive: true });

        wrap.addEventListener('pointerdown', () => {
            startPet();
            triggerSoftPurr();
        });
        wrap.addEventListener('pointermove', (e) => {
            if (e.buttons > 0 || e.pointerType === 'mouse') {
                startPet();
                scheduleEndPet(650);
            }
        }, { passive: true });
        wrap.addEventListener('pointerleave', () => scheduleEndPet(140));
        wrap.addEventListener('click', () => {
            startPet();
            triggerSoftPurr();
            scheduleEndPet(900);
        });

        function tick(now) {
            const dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
            lastTime = now;

            const lerpEye = 1 - Math.exp(-12 * dt);
            const lerpHead = 1 - Math.exp(-7 * dt);
            const lerpPet = 1 - Math.exp(-9 * dt);

            let targetPx = 0;
            let targetPy = 0;
            let targetHeadX = 0;
            let targetHeadY = 0;
            let targetHeadRot = 0;

            if (hasPointer && activeView === 'beranda') {
                const rect = svg.getBoundingClientRect();
                if (rect.width > 0 && rect.height > 0) {
                    const eyeCenterX = rect.left + rect.width * (169 / 460);
                    const eyeCenterY = rect.top + rect.height * (187 / 250);
                    const dx = pointerX - eyeCenterX;
                    const dy = pointerY - eyeCenterY;
                    const dist = Math.hypot(dx, dy);
                    const norm = Math.min(1, dist / 260);
                    const angle = Math.atan2(dy, dx);

                    targetPx = Math.cos(angle) * 7.2 * norm;
                    targetPy = Math.sin(angle) * 6.2 * norm;
                    targetHeadX = Math.cos(angle) * 3.4 * norm;
                    targetHeadY = Math.sin(angle) * 2.2 * norm;
                    targetHeadRot = Math.cos(angle) * 2.1 * norm;
                }
            }

            curPx += (targetPx - curPx) * lerpEye;
            curPy += (targetPy - curPy) * lerpEye;
            curHeadX += (targetHeadX - curHeadX) * lerpHead;
            curHeadY += (targetHeadY - curHeadY) * lerpHead;
            curHeadRot += (targetHeadRot - curHeadRot) * lerpHead;

            const targetPetBlend = isPetting ? 1 : 0;
            curPetBlend += (targetPetBlend - curPetBlend) * lerpPet;

            breathPhase += dt * (1.8 + curPetBlend * 1.4);
            tailPhase += dt * (2.2 + curPetBlend * 3.4);

            const breathScaleY = 1 + Math.sin(breathPhase) * (0.012 + curPetBlend * 0.008);
            const headBobY = Math.sin(breathPhase - 0.5) * 1.4 + curPetBlend * 3.5;
            const tailDeg = Math.sin(tailPhase) * (6.5 + curPetBlend * 7.5);
            const earFoldDeg = curPetBlend * 11 + Math.sin(breathPhase * 1.2) * (curPetBlend * 2.2);

            pupilLeft.setAttribute('transform', `translate(${curPx.toFixed(2)} ${curPy.toFixed(2)})`);
            pupilRight.setAttribute('transform', `translate(${curPx.toFixed(2)} ${curPy.toFixed(2)})`);

            if (headGroup) {
                headGroup.setAttribute(
                    'transform',
                    `translate(${curHeadX.toFixed(2)} ${(curHeadY + headBobY).toFixed(2)}) rotate(${curHeadRot.toFixed(2)} 170 210)`
                );
            }
            if (bodyGroup) {
                bodyGroup.setAttribute(
                    'transform',
                    `translate(238 238) scale(1 ${breathScaleY.toFixed(4)}) translate(-238 -238)`
                );
            }
            if (tailGroup) {
                tailGroup.setAttribute('transform', `rotate(${tailDeg.toFixed(2)} 352 206)`);
            }
            if (earLeft) {
                earLeft.setAttribute('transform', `rotate(${(-earFoldDeg).toFixed(2)} 112 128)`);
            }
            if (earRight) {
                earRight.setAttribute('transform', `rotate(${earFoldDeg.toFixed(2)} 234 130)`);
            }

            requestAnimationFrame(tick);
        }

        requestAnimationFrame(tick);
    }

    /* ==========================================
       11. MODALS, ADMIN TABS & IMAGE PREVIEW
       ========================================== */
    function openModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('active');
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    }

    function closeModalOnBackdrop(e, id) {
        if (e.target && e.target.id === id) closeModal(id);
    }

    function openFosterModal() {
        openModal('fosterModal');
    }

    /**
     * Modal konfirmasi hapus pada dashboard admin (menggantikan confirm() bawaan browser)
     */
    function openDeleteConfirm(petId, petName) {
        const nameEl = document.getElementById('deletePetName');
        const idInput = document.getElementById('deletePetIdInput');
        if (nameEl) nameEl.textContent = petName;
        if (idInput) idInput.value = String(petId);
        openModal('deleteConfirmModal');
    }

    /**
     * Pindah tab Dashboard Admin secara mulus tanpa reload halaman (anti getar)
     */
    function switchAdminTab(tab) {
        const track = document.getElementById('adminTabTrack');
        const nextPanel = document.getElementById(`admin-panel-${tab}`);
        if (!track || !nextPanel) return;

        const currentTab = track.dataset.activeTab || 'pets';
        if (currentTab === tab) return;

        track.dataset.activeTab = tab;

        // Perbarui warna teks tombol & luncurkan pil karamel dengan halus
        track.querySelectorAll('.pill-tab-btn').forEach(btn => {
            const isMatch = btn.dataset.admintab === tab;
            btn.classList.toggle('text-white', isMatch);
            btn.classList.toggle('font-bold', isMatch);
            btn.classList.toggle('text-muted', !isMatch);
            btn.classList.toggle('font-semibold', !isMatch);
        });
        positionSlider('adminTabTrack', 'adminTabSlider', `[data-admintab="${tab}"]`, false);

        // Transisi halus antar panel konten tanpa menggeser layout atas
        document.querySelectorAll('.admin-tab-panel').forEach(panel => {
            const isTarget = panel.id === `admin-panel-${tab}`;
            if (isTarget) {
                panel.classList.remove('hidden-view');
                panel.classList.add('view-entering');
                requestAnimationFrame(() => {
                    requestAnimationFrame(() => {
                        panel.classList.remove('view-entering');
                    });
                });
            } else {
                panel.classList.add('hidden-view');
                panel.classList.remove('view-entering', 'view-leaving');
            }
        });

        // Sinkronkan URL (?tab=...) tanpa reload halaman
        if (window.history && window.history.replaceState) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url.toString());
        }
    }

    /**
     * Pratinjau otomatis foto hewan pada admin/tambah_hewan.php & edit_hewan.php
     */
    function initImagePreview() {
        const fileInput = document.getElementById('petImgFile');
        const urlInput = document.getElementById('petImgUrl');
        const preview = document.getElementById('petImgPreview');
        if (!preview) return;

        if (fileInput) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    if (ev.target?.result) preview.src = ev.target.result;
                };
                reader.readAsDataURL(file);
            });
        }

        if (urlInput) {
            urlInput.addEventListener('input', () => {
                const val = urlInput.value.trim();
                if (val.startsWith('http://') || val.startsWith('https://')) {
                    preview.src = val;
                }
            });
        }
    }

    /**
     * Animasi sliding pill & prefetch cepat saat klik tautan antar halaman PHP
     */
    function initNavLinkTransitions() {
        const prefetched = new Set();
        const prefetchHref = (href) => {
            if (!href || prefetched.has(href) || href.startsWith('#') || href.startsWith('http')) return;
            prefetched.add(href);
            const linkEl = document.createElement('link');
            linkEl.rel = 'prefetch';
            linkEl.href = href;
            document.head.appendChild(linkEl);
        };

        // Prefetch halaman tujuan saat kursor diarahkan ke tombol/link internal
        document.querySelectorAll('a[href$=".php"], a[href*=".php?"]').forEach(a => {
            const href = a.getAttribute('href');
            a.addEventListener('mouseenter', () => prefetchHref(href), { passive: true, once: true });
            a.addEventListener('touchstart', () => prefetchHref(href), { passive: true, once: true });
        });

        const navTrack = document.getElementById('mainNavTrack');
        if (!navTrack) return;

        navTrack.querySelectorAll('a.nav-tab-btn').forEach(link => {
            link.addEventListener('click', (e) => {
                if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;

                const targetHref = link.getAttribute('href');
                const targetView = link.dataset.view;
                if (!targetHref || !targetView) return;

                const currentNav = navTrack.dataset.activePage || activeView;
                if (targetView === currentNav) {
                    e.preventDefault();
                    return;
                }

                e.preventDefault();
                navTrack.dataset.activePage = targetView;

                navTrack.querySelectorAll('.nav-tab-btn').forEach(btn => {
                    const isMatch = btn === link;
                    btn.classList.toggle('text-white', isMatch);
                    btn.classList.toggle('font-bold', isMatch);
                    btn.classList.toggle('text-muted', !isMatch);
                    btn.classList.toggle('font-semibold', !isMatch);
                });
                positionSlider('mainNavTrack', 'mainNavSlider', `[data-view="${targetView}"]`, false);

                const mainEl = document.querySelector('main');
                if (mainEl) {
                    mainEl.style.transition = 'opacity 0.14s ease, transform 0.16s cubic-bezier(0.22, 1, 0.36, 1)';
                    mainEl.style.opacity = '0';
                    mainEl.style.transform = 'translateY(6px)';
                }

                setTimeout(() => {
                    window.location.href = targetHref;
                }, 140);
            });
        });

        window.addEventListener('pageshow', (e) => {
            const mainEl = document.querySelector('main');
            if (mainEl) {
                mainEl.style.opacity = '';
                mainEl.style.transform = '';
            }
            if (e.persisted) {
                const activeNav = navTrack.dataset.activePage || activeView;
                positionSlider('mainNavTrack', 'mainNavSlider', `[data-view="${activeNav}"]`, true);
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop.active').forEach(m => m.classList.remove('active'));
            closeFilterDropdown();
        }
    });

    /* ==========================================
       12. INISIALISASI GLOBAL SAAT HALAMAN SIAP
       ========================================== */
    function initApp() {
        try {
            initFavicon();
            initTheme();
            enhanceCustomSelects(document, false);
            updateFavBadge();
            renderHomePreview();
            renderQuizMatch(false);
            renderPets();
            renderCompareDock();
            renderCalculator();
            updateTestimonialProgress();
            initRoadmapHover();
            initPeekingCatInteraction();
            initImagePreview();
            initNavLinkTransitions();

            // Tampilkan notifikasi flash dari PHP jika ada
            if (window.PAWHOME_FLASH && window.PAWHOME_FLASH.message) {
                showToast(window.PAWHOME_FLASH.message);
            }

            // Jika sedang di index.php dan ada query ?view=katalog atau ?view=rescue
            const initialView = document.body?.dataset?.initialView;
            if (initialView && document.getElementById(`view-${initialView}`)) {
                switchView(initialView, true);
            }
            const syncAllSliders = (instant = false) => {
                // Navbar desktop
                const navTrack = document.getElementById('mainNavTrack');
                if (navTrack) {
                    const activeNav = navTrack.dataset.activePage || activeView;
                    positionSlider('mainNavTrack', 'mainNavSlider', `[data-view="${activeNav}"]`, instant);
                }
                // Quiz Jodoh Anabul
                if (document.getElementById('quizSpeciesTrack')) {
                    syncQuizSliders(instant);
                }
                // Kalkulator Panduan & Biaya
                if (document.getElementById('calcSpeciesTrack')) {
                    positionSlider('calcSpeciesTrack', 'calcSpeciesSlider', `[data-species="${calcSpecies}"]`, instant);
                    positionSlider('calcTierTrack', 'calcTierSlider', `[data-tier="${calcTier}"]`, instant);
                }
                // Admin Tab Track
                const adminTrack = document.getElementById('adminTabTrack');
                if (adminTrack) {
                    const activeTab = adminTrack.dataset.activeTab || 'pets';
                    positionSlider('adminTabTrack', 'adminTabSlider', `[data-admintab="${activeTab}"]`, instant);
                }
                updateTestimonialProgress();
            };

            syncAllSliders(true);
            requestAnimationFrame(() => syncAllSliders(true));
            if (document.fonts && document.fonts.ready) {
                document.fonts.ready.then(() => syncAllSliders(true));
            }
            window.addEventListener('resize', () => syncAllSliders(true));
        } catch (err) {
            console.error('Gagal menginisialisasi PawHome:', err);
        }
    }

    // Ekspos fungsi yang dipanggil dari atribut onclick/oninput di HTML/PHP
    window.toggleTheme = toggleTheme;
    window.showToast = showToast;
    window.switchView = switchView;
    window.handleHeroSearch = handleHeroSearch;
    window.toggleFilterDropdown = toggleFilterDropdown;
    window.selectFilter = selectFilter;
    window.resetFilters = resetFilters;
    window.toggleFavorite = toggleFavorite;
    window.setQuizOption = setQuizOption;
    window.cycleQuizAlt = cycleQuizAlt;
    window.toggleCompare = toggleCompare;
    window.clearCompare = clearCompare;
    window.openCompareModal = openCompareModal;
    window.setCalcSpecies = setCalcSpecies;
    window.setCalcTier = setCalcTier;
    window.setGroomStep = setGroomStep;
    window.renderCalculator = renderCalculator;
    window.toggleFaq = toggleFaq;
    window.scrollTestimonials = scrollTestimonials;
    window.updateTestimonialProgress = updateTestimonialProgress;
    window.openModal = openModal;
    window.closeModal = closeModal;
    window.closeModalOnBackdrop = closeModalOnBackdrop;
    window.openFosterModal = openFosterModal;
    window.openDeleteConfirm = openDeleteConfirm;
    window.switchAdminTab = switchAdminTab;
    window.renderPets = renderPets;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initApp);
    } else {
        initApp();
    }
})();