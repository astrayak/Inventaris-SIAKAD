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

/* ---------- Page transitions ---------- */
function initPageTransitions() {
    document.body.classList.remove('is-navigating');

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a[href]');
        if (!link || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        const url = new URL(href, window.location.href);
        if (url.origin !== window.location.origin) {
            return;
        }

        if (prefersReducedMotion()) {
            return;
        }

        document.body.classList.add('is-navigating');
    });

    window.addEventListener('pageshow', () => {
        document.body.classList.remove('is-navigating');
    });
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
    initPageTransitions();
    initFormFeedback();
});
