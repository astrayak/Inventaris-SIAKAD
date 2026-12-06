import jsQR from 'jsqr';

/* =========================================================================
   Inventaris Sekolah - shared interactions
   ========================================================================= */

const prefersReducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

/* ---------- Sidebar ---------- */
function initSidebar() {
    const body = document.body;
    const toggle = document.getElementById('menuToggle');
    const close = document.getElementById('sidebarClose');
    const scrim = document.getElementById('sidebarScrim');
    const sidebar = document.getElementById('sidebar');

    if (!toggle || !sidebar) {
        return;
    }

    const syncInert = (open) => {
        if (window.innerWidth <= 860) {
            sidebar.inert = !open;
        } else {
            sidebar.inert = false;
        }
    };

    const setOpen = (open) => {
        body.classList.toggle('sidebar-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        syncInert(open);
        if (open) {
            const first = sidebar.querySelector(FOCUSABLE);
            if (first) {
                window.setTimeout(() => first.focus(), 120);
            }
        }
    };

    syncInert(false);

    toggle.addEventListener('click', () => {
        setOpen(!body.classList.contains('sidebar-open'));
    });

    close?.addEventListener('click', () => setOpen(false));
    scrim?.addEventListener('click', () => setOpen(false));

    sidebar.querySelectorAll('.nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 860) {
                setOpen(false);
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && body.classList.contains('sidebar-open')) {
            setOpen(false);
            toggle.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 860) {
            body.classList.remove('sidebar-open');
            toggle.setAttribute('aria-expanded', 'false');
        }
        syncInert(body.classList.contains('sidebar-open'));
    });
}

/* ---------- User menu ---------- */
function initUserMenu() {
    const menu = document.querySelector('[data-user-menu]');
    if (!menu) {
        return;
    }

    const button = menu.querySelector('[data-user-menu-button]');
    const panel = menu.querySelector('[data-user-menu-panel]');
    if (!button || !panel) {
        return;
    }

    const setOpen = (open) => {
        panel.classList.toggle('is-open', open);
        button.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    button.addEventListener('click', (event) => {
        event.stopPropagation();
        setOpen(!panel.classList.contains('is-open'));
    });

    document.addEventListener('click', (event) => {
        if (!menu.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setOpen(false);
        }
    });

    panel.querySelectorAll('a, button').forEach((item) => {
        item.addEventListener('click', () => setOpen(false));
    });
}

/* ---------- Theme ---------- */
function initTheme() {
    const root = document.documentElement;
    const buttons = document.querySelectorAll('[data-theme-toggle]');

    const apply = (theme, persist) => {
        root.setAttribute('data-theme', theme);
        if (persist) {
            try {
                localStorage.setItem('inventaris_theme', theme);
            } catch (error) {
                /* storage can be unavailable */
            }
        }

        buttons.forEach((button) => {
            const icon = button.querySelector('i');
            const label = button.querySelector('[data-theme-label]');
            const isDark = theme === 'dark';
            if (icon) {
                icon.className = isDark ? 'fa-solid fa-sun' : 'fa-solid fa-moon';
            }
            if (label) {
                label.textContent = isDark ? 'Terang' : 'Gelap';
            }
            button.setAttribute(
                'aria-label',
                isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'
            );
            button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
        });

        document.querySelectorAll('[data-theme-option]').forEach((option) => {
            const selected = option.getAttribute('data-theme-option') === theme;
            option.classList.toggle('is-selected', selected);
            option.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });
    };

    apply(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light', false);

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            apply(next, true);
        });
    });

    document.querySelectorAll('[data-theme-option]').forEach((option) => {
        option.addEventListener('click', () => {
            apply(option.getAttribute('data-theme-option'), true);
        });
    });

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
        try {
            if (!localStorage.getItem('inventaris_theme')) {
                apply(event.matches ? 'dark' : 'light', false);
            }
        } catch (error) {
            /* ignore */
        }
    });
}

/* ---------- Font scale ---------- */
function initFontScale() {
    const STORAGE_KEY = 'inventaris_font_size';
    const DEFAULT_SIZE = 100;
    const MIN_SIZE = 85;
    const MAX_SIZE = 120;
    const STEP = 5;

    const slider = document.getElementById('fontSizeSlider');
    const label = document.getElementById('fontSizeLabel');
    const decrease = document.getElementById('fontDecrease');
    const increase = document.getElementById('fontIncrease');
    const reset = document.getElementById('fontReset');

    if (!slider && !decrease && !increase) {
        return;
    }

    const apply = (value, persist) => {
        const size = Math.max(MIN_SIZE, Math.min(MAX_SIZE, Number(value) || DEFAULT_SIZE));
        document.documentElement.style.fontSize = `${size}%`;

        if (slider) {
            slider.value = size;
        }
        if (label) {
            label.textContent = `${size}%`;
        }
        if (decrease) {
            decrease.disabled = size <= MIN_SIZE;
        }
        if (increase) {
            increase.disabled = size >= MAX_SIZE;
        }

        if (persist) {
            try {
                localStorage.setItem(STORAGE_KEY, String(size));
            } catch (error) {
                /* ignore */
            }
        }
    };

    let saved = DEFAULT_SIZE;
    try {
        saved = Number(localStorage.getItem(STORAGE_KEY)) || DEFAULT_SIZE;
    } catch (error) {
        saved = DEFAULT_SIZE;
    }

    apply(saved, false);

    slider?.addEventListener('input', (event) => apply(event.target.value, true));
    decrease?.addEventListener('click', () => apply(Number(slider?.value || DEFAULT_SIZE) - STEP, true));
    increase?.addEventListener('click', () => apply(Number(slider?.value || DEFAULT_SIZE) + STEP, true));
    reset?.addEventListener('click', () => apply(DEFAULT_SIZE, true));
}

/* ---------- Modals ---------- */
let lastFocused = null;

function openModal(modal) {
    if (!modal) {
        return;
    }
    lastFocused = document.activeElement;
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';

    const focusable = modal.querySelector(FOCUSABLE);
    if (focusable) {
        window.setTimeout(() => focusable.focus(), 60);
    }
}

function closeModal(modal) {
    if (!modal) {
        return;
    }
    modal.classList.remove('is-open');
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (lastFocused && typeof lastFocused.focus === 'function') {
        lastFocused.focus();
    }
}

function initModals() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-modal-open]');
        if (opener) {
            event.preventDefault();
            openModal(document.querySelector(opener.getAttribute('data-modal-open')));
            return;
        }

        const closer = event.target.closest('[data-modal-close]');
        if (closer) {
            event.preventDefault();
            closeModal(closer.closest('.modal'));
            return;
        }

        if (event.target.classList.contains('modal')) {
            closeModal(event.target);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        const open = document.querySelector('.modal.is-open');
        if (open) {
            closeModal(open);
        }
    });
}

/* ---------- Confirm before delete ---------- */
function initConfirmForms() {
    const modal = document.getElementById('confirmModal');
    if (!modal) {
        return;
    }

    const title = document.getElementById('confirmTitle');
    const text = document.getElementById('confirmText');
    const accept = document.getElementById('confirmAccept');
    let pendingForm = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) {
            return;
        }
        if (form.dataset.confirmed === 'true') {
            return;
        }

        event.preventDefault();
        pendingForm = form;

        const message = form.getAttribute('data-confirm') || 'Data yang dihapus tidak dapat dikembalikan.';
        if (title) {
            title.textContent = form.getAttribute('data-title') || 'Hapus data ini?';
        }
        if (text) {
            text.textContent = message;
        }
        if (accept) {
            accept.textContent = form.getAttribute('data-action') || 'Ya, hapus';
        }

        openModal(modal);
    });

    accept?.addEventListener('click', () => {
        if (!pendingForm) {
            return;
        }
        pendingForm.dataset.confirmed = 'true';
        closeModal(modal);
        pendingForm.requestSubmit ? pendingForm.requestSubmit() : pendingForm.submit();
    });
}

/* ---------- Logout modal ---------- */
function initLogout() {
    const modal = document.getElementById('logoutModal');
    const form = document.getElementById('logoutForm');
    if (!modal || !form) {
        return;
    }

    document.querySelectorAll('[data-logout]').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();
            openModal(modal);
        });
    });

    document.getElementById('logoutConfirm')?.addEventListener('click', () => {
        form.submit();
    });
}

/* ---------- Alerts ---------- */
function initAlerts() {
    document.querySelectorAll('[data-auto-dismiss]').forEach((alert) => {
        const delay = Number(alert.getAttribute('data-auto-dismiss')) || 5000;
        const dismiss = () => {
            alert.classList.add('is-fading');
            window.setTimeout(() => alert.remove(), 260);
        };
        const timer = window.setTimeout(dismiss, delay);

        alert.addEventListener('mouseenter', () => window.clearTimeout(timer), { once: true });
        alert.querySelector('[data-dismiss]')?.addEventListener('click', dismiss);
    });
}

/* ---------- Password visibility ---------- */
function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const input = document.getElementById(toggle.getAttribute('data-password-toggle'));
            if (!input) {
                return;
            }
            const reveal = input.type === 'password';
            input.type = reveal ? 'text' : 'password';
            const icon = toggle.querySelector('i');
            if (icon) {
                icon.className = reveal ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
            }
            toggle.setAttribute('aria-label', reveal ? 'Sembunyikan password' : 'Tampilkan password');
            toggle.setAttribute('aria-pressed', reveal ? 'true' : 'false');
        });
    });
}

/* ---------- Page load reveal ---------- */
const REVEAL_EASE = 'cubic-bezier(0.22, 0.61, 0.36, 1)';
const REVEAL_GROUPS = '.metric-grid, .dashboard-panels';

function collectRevealBlocks(container) {
    const root = container.querySelector(':scope > .page') || container;
    const blocks = [];

    Array.from(root.children).forEach((block) => {
        if (block.matches(REVEAL_GROUPS)) {
            blocks.push(...Array.from(block.children));
        } else {
            blocks.push(block);
        }
    });

    return blocks;
}

function initPageReveal() {
    if (prefersReducedMotion()) {
        return;
    }

    const container = document.querySelector('.app-content') || document.querySelector('.auth-shell');
    if (!container) {
        return;
    }

    collectRevealBlocks(container).forEach((block, index) => {
        block.animate(
            [
                { opacity: 0, transform: 'translateY(14px)' },
                { opacity: 1, transform: 'translateY(0)' },
            ],
            {
                duration: 520,
                delay: Math.min(index, 10) * 55,
                easing: REVEAL_EASE,
                fill: 'backwards',
            }
        );
    });
}

/* ---------- Page navigation without full reload ---------- */
const PAGE_CONTENT = '.app-content';
const PAGE_SCRIPTS = '#page-scripts';
const prefetchedPages = new Map();
let navigationToken = 0;

function isAppPage() {
    return Boolean(document.querySelector(PAGE_CONTENT));
}

function resolveNavigation(event) {
    if (event.defaultPrevented || event.button > 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return null;
    }

    const link = event.target.closest('a[href]');
    if (!link || link.target === '_blank' || link.hasAttribute('download') || link.dataset.noSpa !== undefined) {
        return null;
    }

    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || /^(mailto:|tel:|javascript:)/i.test(href)) {
        return null;
    }

    const url = new URL(href, window.location.href);
    if (url.origin !== window.location.origin || !/^https?:$/.test(url.protocol)) {
        return null;
    }

    return url.href === window.location.href ? null : url;
}

function fetchPage(url) {
    const prefetched = prefetchedPages.get(url.href);
    prefetchedPages.clear();

    if (prefetched) {
        return prefetched;
    }

    return fetch(url.href, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    });
}

function activateScripts(root) {
    if (!root) {
        return;
    }

    root.querySelectorAll('script').forEach((script) => {
        const clone = document.createElement('script');
        Array.from(script.attributes).forEach((attribute) => {
            clone.setAttribute(attribute.name, attribute.value);
        });
        clone.textContent = script.textContent;
        script.replaceWith(clone);
    });
}

function syncNavigation(doc) {
    ['.side-nav .nav-link', '.side-user'].forEach((selector) => {
        const currentLinks = new Map();
        document.querySelectorAll(selector).forEach((link) => {
            currentLinks.set(link.getAttribute('href'), link);
        });

        doc.querySelectorAll(selector).forEach((link) => {
            const target = currentLinks.get(link.getAttribute('href'));
            if (!target) {
                return;
            }

            target.className = link.className;

            if (link.hasAttribute('aria-current')) {
                target.setAttribute('aria-current', link.getAttribute('aria-current'));
            } else {
                target.removeAttribute('aria-current');
            }
        });
    });

    const search = document.getElementById('globalSearch');
    const nextSearch = doc.getElementById('globalSearch');
    if (search && nextSearch && document.activeElement !== search) {
        search.value = nextSearch.value;
    }
}

function swapPageScripts(doc) {
    const current = document.querySelector(PAGE_SCRIPTS);
    const next = doc.querySelector(PAGE_SCRIPTS);
    if (!current || !next) {
        return;
    }

    current.replaceChildren();
    Array.from(next.children).forEach((node) => {
        current.appendChild(document.importNode(node, true));
    });

    activateScripts(current);
}

async function navigateTo(url, { push = true } = {}) {
    if (!isAppPage()) {
        window.location.href = url.href;
        return;
    }

    const token = ++navigationToken;
    document.body.classList.add('is-page-loading');

    try {
        const response = await fetchPage(url);
        const contentType = response.headers.get('content-type') || '';

        if (!response.ok || !contentType.includes('text/html')) {
            throw new Error('Bukan halaman aplikasi.');
        }

        const html = await response.text();
        if (token !== navigationToken) {
            return;
        }

        const doc = new DOMParser().parseFromString(html, 'text/html');
        const nextContent = doc.querySelector(PAGE_CONTENT);
        if (!nextContent) {
            window.location.href = url.href;
            return;
        }

        const imported = document.importNode(nextContent, true);
        document.querySelector(PAGE_CONTENT).replaceWith(imported);

        if (doc.title) {
            document.title = doc.title;
        }

        syncNavigation(doc);
        swapPageScripts(doc);
        activateScripts(imported);

        if (push) {
            window.history.pushState({ inventarisSpa: true }, '', url.href);
        }

        const root = document.documentElement;
        const previousScrollBehavior = root.style.scrollBehavior;
        root.style.scrollBehavior = 'auto';
        window.scrollTo(0, 0);
        root.style.scrollBehavior = previousScrollBehavior;

        const main = document.getElementById('main-content');
        if (main) {
            main.setAttribute('tabindex', '-1');
            main.focus({ preventScroll: true });
        }

        initAlerts();
        initPasswordToggles();
        initCapsLock();
        initQRScan();
        initPeminjamCamera();
        initPeminjamQRScan();
        initPeminjamanQrModal();
        initPageReveal();
    } catch (error) {
        window.location.href = url.href;
        return;
    } finally {
        if (token === navigationToken) {
            document.body.classList.remove('is-page-loading');
        }
    }
}

function initPageNavigation() {
    document.addEventListener('click', (event) => {
        const url = resolveNavigation(event);
        if (!url || !isAppPage()) {
            return;
        }

        event.preventDefault();
        navigateTo(url);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || !isAppPage()) {
            return;
        }
        if (form.dataset.noSpa !== undefined || form.hasAttribute('data-confirm')) {
            return;
        }
        if (form.method.toLowerCase() !== 'get') {
            return;
        }

        event.preventDefault();

        const url = new URL(form.getAttribute('action') || window.location.href, window.location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        navigateTo(url);
    });

    window.addEventListener('popstate', () => {
        navigateTo(new URL(window.location.href), { push: false });
    });

    const prefetch = (event) => {
        if (!isAppPage()) {
            return;
        }

        const url = resolveNavigation(event);
        if (!url || prefetchedPages.has(url.href)) {
            return;
        }

        prefetchedPages.set(
            url.href,
            fetch(url.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            }).catch(() => null)
        );
    };

    document.addEventListener('pointerover', prefetch, { passive: true });
    document.addEventListener('focusin', prefetch);
}

/* ---------- Submit feedback ---------- */
function initFormFeedback() {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.dataset.noFeedback === 'true') {
            return;
        }

        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== 'true') {
            return;
        }

        if (form.method.toLowerCase() === 'get') {
            return;
        }

        const button = form.querySelector('button[type="submit"], button:not([type])');
        if (button && !button.disabled) {
            window.setTimeout(() => {
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
            }, 0);
        }
    });
}

/* ---------- Caps Lock hint ---------- */
function initCapsLock() {
    document.querySelectorAll('[data-caps-warning]').forEach((input) => {
        const warning = document.querySelector(input.getAttribute('data-caps-warning'));
        if (!warning) {
            return;
        }

        const update = (event) => {
            if (typeof event.getModifierState !== 'function') {
                return;
            }
            warning.hidden = !event.getModifierState('CapsLock');
        };

        input.addEventListener('keydown', update);
        input.addEventListener('keyup', update);
        input.addEventListener('blur', () => {
            warning.hidden = true;
        });
    });
}

/* ---------- QR Scan ---------- */
function initQRScan() {
    const openBtn = document.getElementById('openQRScan');
    const modal = document.getElementById('qrScanModal');
    const video = document.getElementById('qrScanVideo');
    const status = document.getElementById('qrScanStatus');
    const closeBtn = document.getElementById('qrScanClose');
    if (!openBtn || !modal || !video) return;

    let stream = null;
    let raf = null;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    const stop = () => {
        if (raf) cancelAnimationFrame(raf);
        raf = null;
        if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
        video.srcObject = null;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    const tick = () => {
        if (!stream) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const image = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(image.data, image.width, image.height);
            if (code && code.data) {
                const value = code.data.trim();
                if (status) status.textContent = 'Kode terdeteksi: ' + value;
                stop();
                const match = value.match(/(\d+)/);
                const base = window.location.origin + '/inventaris/';
                if (/^https?:\/\//i.test(value)) { window.location.href = value; return; }
                if (match) { window.location.href = base + match[1]; return; }
                window.location.href = base + '?search=' + encodeURIComponent(value);
                return;
            }
        }
        raf = requestAnimationFrame(tick);
    };

    const start = async () => {
        try {
            if (status) status.textContent = 'Arahkan kamera ke kode QR barang.';
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
            video.srcObject = stream;
            await video.play();
            raf = requestAnimationFrame(tick);
        } catch (e) {
            if (status) status.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan.';
        }
    };

    openBtn.addEventListener('click', start);
    closeBtn?.addEventListener('click', stop);
    modal.addEventListener('click', (e) => { if (e.target === modal) stop(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && modal.classList.contains('is-open')) stop(); });
}

/* ---------- Peminjam: Live Camera Photo ---------- */
function initPeminjamCamera() {
    const fileInput = document.getElementById('foto_kondisi');
    if (!fileInput) {
        return;
    }

    const openBtn = document.getElementById('openLiveCamera');
    const modal = document.getElementById('liveCameraModal');
    const video = document.getElementById('liveCameraVideo');
    const status = document.getElementById('liveCameraStatus');
    const captureBtn = document.getElementById('liveCameraCapture');
    const switchBtn = document.getElementById('liveCameraSwitch');
    const closeBtn = document.getElementById('liveCameraClose');

    const previewWrap = document.getElementById('fotoPreviewWrap');
    const previewImg = document.getElementById('fotoPreviewImg');
    const previewName = document.getElementById('fotoPreviewName');
    const clearBtn = document.getElementById('clearFotoBtn');

    let stream = null;
    let facingMode = 'environment';
    let objectUrl = null;
    const canvas = document.createElement('canvas');

    const showPreview = (file) => {
        if (!previewWrap || !previewImg) {
            return;
        }
        if (objectUrl) {
            URL.revokeObjectURL(objectUrl);
            objectUrl = null;
        }
        if (!file) {
            previewWrap.hidden = true;
            previewImg.removeAttribute('src');
            return;
        }
        objectUrl = URL.createObjectURL(file);
        previewImg.src = objectUrl;
        if (previewName) {
            const sizeKb = Math.max(1, Math.round(file.size / 1024));
            previewName.textContent = `${file.name} (${sizeKb} KB)`;
        }
        previewWrap.hidden = false;
    };

    fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        showPreview(file || null);
    });

    clearBtn?.addEventListener('click', () => {
        fileInput.value = '';
        showPreview(null);
    });

    if (!openBtn || !modal || !video) {
        return;
    }

    const stopStream = () => {
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        video.srcObject = null;
    };

    const closeCameraModal = () => {
        stopStream();
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    const startStream = async () => {
        stopStream();
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (status) {
                status.textContent = 'Browser tidak mendukung akses kamera langsung.';
            }
            if (captureBtn) {
                captureBtn.disabled = true;
            }
            return;
        }

        try {
            if (status) {
                status.textContent = 'Arahkan kamera ke kondisi alat, lalu tekan Ambil foto.';
            }
            if (captureBtn) {
                captureBtn.disabled = false;
            }
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facingMode } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
        } catch (error) {
            if (status) {
                status.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan.';
            }
            if (captureBtn) {
                captureBtn.disabled = true;
            }
        }
    };

    openBtn.addEventListener('click', () => {
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        startStream();
    });

    switchBtn?.addEventListener('click', () => {
        facingMode = facingMode === 'environment' ? 'user' : 'environment';
        startStream();
    });

    captureBtn?.addEventListener('click', () => {
        if (!stream || !video.videoWidth || !video.videoHeight) {
            return;
        }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        const ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

        canvas.toBlob(
            (blob) => {
                if (!blob) {
                    return;
                }
                const file = new File([blob], `foto-kondisi-${Date.now()}.jpg`, {
                    type: 'image/jpeg',
                });
                const dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
                fileInput.dispatchEvent(new Event('change'));
                closeCameraModal();
            },
            'image/jpeg',
            0.9
        );
    });

    closeBtn?.addEventListener('click', closeCameraModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeCameraModal();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            closeCameraModal();
        }
    });
}

/* ---------- Peminjam: QR Scan to Select Alat ---------- */
function initPeminjamQRScan() {
    const modal = document.getElementById('peminjamQrScanModal');
    const video = document.getElementById('peminjamQrScanVideo');
    const status = document.getElementById('peminjamQrScanStatus');
    const closeBtn = document.getElementById('peminjamQrScanClose');
    const select = document.getElementById('alat_id');
    const jumlah = document.getElementById('jumlah');
    const triggers = document.querySelectorAll('#openPeminjamQRScan, [data-open-peminjam-qr]');

    if (!modal || !video || !select || triggers.length === 0) {
        return;
    }

    let stream = null;
    let raf = null;
    let lastMissedAt = 0;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });

    const stop = () => {
        if (raf) {
            cancelAnimationFrame(raf);
            raf = null;
        }
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        video.srcObject = null;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    const findMatchingOption = (rawValue) => {
        const value = rawValue.trim();
        const lower = value.toLowerCase();
        const options = Array.from(select.options);

        let matched = options.find((opt) => opt.dataset.kode && opt.dataset.kode === lower);
        if (matched) {
            return matched;
        }

        const urlMatch = value.match(/\/inventaris\/(\d+)/i);
        const idCandidate = urlMatch ? urlMatch[1] : (/^\d+$/.test(value) ? value : null);
        if (idCandidate) {
            matched = options.find((opt) => opt.value === idCandidate);
        }

        return matched || null;
    };

    const tick = () => {
        if (!stream) {
            return;
        }
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const image = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(image.data, image.width, image.height);

            if (code && code.data) {
                const value = code.data.trim();
                const matched = findMatchingOption(value);
                if (matched) {
                    select.value = matched.value;
                    select.dispatchEvent(new Event('change'));
                    stop();

                    const form = document.getElementById('form-peminjaman');
                    form?.scrollIntoView({
                        behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                        block: 'center',
                    });
                    window.setTimeout(() => {
                        jumlah?.focus();
                        jumlah?.select();
                    }, 220);
                    return;
                }

                const now = Date.now();
                if (now - lastMissedAt > 1500) {
                    lastMissedAt = now;
                    if (status) {
                        status.textContent = `Kode "${value}" tidak cocok dengan alat yang tersedia.`;
                    }
                }
            }
        }
        raf = requestAnimationFrame(tick);
    };

    const start = async () => {
        try {
            if (status) {
                status.textContent = 'Arahkan kamera ke kode QR alat.';
            }
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            video.srcObject = stream;
            await video.play();
            raf = requestAnimationFrame(tick);
        } catch (error) {
            if (status) {
                status.textContent = 'Kamera tidak dapat diakses. Pastikan izin kamera diberikan.';
            }
        }
    };

    triggers.forEach((btn) => btn.addEventListener('click', start));
    closeBtn?.addEventListener('click', stop);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            stop();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && modal.classList.contains('is-open')) {
            stop();
        }
    });
}

/* ---------- Peminjam: View Peminjaman QR Modal ---------- */
function initPeminjamanQrModal() {
    const modal = document.getElementById('peminjamanQrModal');
    const body = document.getElementById('peminjamanQrBody');
    const codeLabel = document.getElementById('peminjamanQrCodeLabel');
    if (!modal || !body) {
        return;
    }

    document.querySelectorAll('[data-show-peminjaman-qr]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.getAttribute('data-show-peminjaman-qr');
            const kode = button.getAttribute('data-kode-peminjaman') || '';
            const source = document.getElementById(`qr-source-${id}`);
            if (!source) {
                return;
            }
            body.innerHTML = source.innerHTML;
            if (codeLabel) {
                codeLabel.textContent = kode;
            }
            openModal(modal);
        });
    });
}

/* ---------- Boot ---------- */
document.addEventListener('DOMContentLoaded', () => {
    initSidebar();
    initUserMenu();
    initTheme();
    initFontScale();
    initModals();
    initConfirmForms();
    initLogout();
    initAlerts();
    initPasswordToggles();
    initCapsLock();
    initQRScan();
    initPeminjamCamera();
    initPeminjamQRScan();
    initPeminjamanQrModal();
    initPageReveal();
    initPageNavigation();
    initFormFeedback();
});
