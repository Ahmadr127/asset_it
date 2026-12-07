/**
 * Toast notification ringan tanpa dependency.
 *
 * Pemakaian:
 *   Toast.success('Data berhasil disimpan.');
 *   Toast.error('Gagal menyimpan data.');
 *   Toast.status('Informasi umum.');            // default
 *   Toast.warning('Perhatian.');
 *   Toast.info('Info.');
 *   Toast.show('Pesan biasa.');                 // otomatis status
 *   Toast.show('error', 'Pesan error.', { duration: 8000 });
 */
(function () {
    'use strict';

    var ROOT_ID = 'toast-root';
    var STYLE_ID = 'toast-styles';
    var MAX_TOASTS = 5;

    var TYPES = {
        status: {
            icon: 'info',
            duration: 4500,
            message: 'Informasi.',
            role: 'status',
        },
        success: {
            icon: 'success',
            duration: 4000,
            message: 'Berhasil.',
            role: 'status',
        },
        error: {
            icon: 'error',
            duration: 6000,
            message: 'Terjadi kesalahan.',
            role: 'alert',
        },
        warning: {
            icon: 'warning',
            duration: 6000,
            message: 'Perhatian.',
            role: 'alert',
        },
        info: {
            icon: 'info',
            duration: 4500,
            message: 'Informasi.',
            role: 'status',
        },
    };

    var ALIASES = {
        default: 'status',
        danger: 'error',
        err: 'error',
        warn: 'warning',
    };

    var ICONS = {
        success:
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>',
        error:
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>',
        warning:
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
        info:
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    };

    var CLOSE_ICON =
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

    function normalizeType(type) {
        var key = String(type || 'status').toLowerCase();
        if (TYPES[key]) return key;
        if (ALIASES[key]) return ALIASES[key];
        return 'status';
    }

    function isType(value) {
        var key = String(value || '').toLowerCase();
        return Boolean(TYPES[key] || ALIASES[key]);
    }

    function ensureStyles() {
        if (document.getElementById(STYLE_ID)) return;

        var style = document.createElement('style');
        style.id = STYLE_ID;
        style.textContent = [
            '#toast-root{position:fixed;top:1rem;right:1rem;z-index:9999;display:flex;flex-direction:column;gap:.5rem;width:min(22rem,calc(100vw - 2rem));pointer-events:none;font-family:inherit}',
            '.toast-item{position:relative;display:flex;align-items:flex-start;gap:.625rem;width:100%;padding:.75rem .875rem;border:1px solid #e2e8f0;border-radius:.625rem;background:#fff;color:#1e293b;box-shadow:0 10px 25px -5px rgba(15,23,42,.18),0 4px 6px -4px rgba(15,23,42,.1);font-size:.875rem;line-height:1.4;overflow:hidden;pointer-events:auto;opacity:0;transform:translateY(-.5rem) scale(.98);transition:opacity .2s ease,transform .2s ease}',
            '.toast-item.is-visible{opacity:1;transform:translateY(0) scale(1)}',
            '.toast-item.is-leaving{opacity:0;transform:translateY(-.25rem) scale(.98)}',
            '.toast-icon{display:flex;flex-shrink:0;margin-top:.05rem;color:#64748b}',
            '.toast-icon svg{width:1.125rem;height:1.125rem}',
            '.toast-message{flex:1;min-width:0;overflow-wrap:anywhere;white-space:pre-line}',
            '.toast-close{display:flex;flex-shrink:0;align-items:center;justify-content:center;margin:-.25rem -.25rem -.25rem 0;padding:.25rem;border:0;border-radius:.375rem;background:transparent;color:currentColor;opacity:.55;cursor:pointer;transition:opacity .15s ease,background-color .15s ease}',
            '.toast-close:hover{opacity:1;background:rgba(15,23,42,.06)}',
            '.toast-close:focus-visible{opacity:1;outline:2px solid currentColor;outline-offset:1px}',
            '.toast-close svg{width:.875rem;height:.875rem}',
            '.toast-progress{position:absolute;left:0;bottom:0;width:100%;height:2px;background:currentColor;opacity:.25;transform-origin:left center}',
            '.toast-item.is-visible .toast-progress{animation-name:toast-progress;animation-timing-function:linear;animation-fill-mode:forwards}',
            '.toast-item.is-paused .toast-progress{animation-play-state:paused}',
            '.toast-item--status,.toast-item--info{border-color:#b6e3e1;background:#f0fbfa;color:#115e59}',
            '.toast-item--status .toast-icon,.toast-item--info .toast-icon{color:#007774}',
            '.toast-item--success{border-color:#bbf7d0;background:#f0fdf4;color:#166534}',
            '.toast-item--success .toast-icon{color:#16a34a}',
            '.toast-item--error{border-color:#fecaca;background:#fef2f2;color:#991b1b}',
            '.toast-item--error .toast-icon{color:#dc2626}',
            '.toast-item--warning{border-color:#fde68a;background:#fffbeb;color:#92400e}',
            '.toast-item--warning .toast-icon{color:#d97706}',
            '@keyframes toast-progress{from{transform:scaleX(1)}to{transform:scaleX(0)}}',
            '@media (max-width:640px){#toast-root{top:.75rem;right:.75rem;left:.75rem;width:auto}}',
            '@media (prefers-reduced-motion:reduce){.toast-item,.toast-close{transition:none}.toast-item.is-visible .toast-progress{animation:none;opacity:0}}',
        ].join('\n');

        (document.head || document.documentElement).appendChild(style);
    }

    function ensureRoot() {
        var root = document.getElementById(ROOT_ID);

        if (!root) {
            root = document.createElement('div');
            root.id = ROOT_ID;
            root.setAttribute('aria-live', 'polite');
            root.setAttribute('aria-atomic', 'false');
            (document.body || document.documentElement).appendChild(root);
        }

        return root;
    }

    function removeToast(el, immediate) {
        if (el.dataset.toastState === 'closed') return;
        el.dataset.toastState = 'closed';

        if (el._toastTimer) {
            clearTimeout(el._toastTimer);
            el._toastTimer = null;
        }

        el.classList.remove('is-visible');
        el.classList.add('is-leaving');

        window.setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, immediate ? 0 : 200);
    }

    function show(type, message, options) {
        // Mendukung Toast.show('Pesan') -> status, dan Toast.show('error', 'Pesan').
        if (!isType(type)) {
            options = message;
            message = type;
            type = 'status';
        }

        type = normalizeType(type);
        options = options || {};

        var config = TYPES[type];
        var text = message === undefined || message === null || String(message).trim() === ''
            ? config.message
            : String(message);
        var duration = Number(options.duration);

        if (!Number.isFinite(duration) || duration <= 0) {
            duration = config.duration;
        }

        ensureStyles();
        var root = ensureRoot();

        // Batasi jumlah toast agar layar tidak penuh.
        var existing = root.querySelectorAll('.toast-item:not(.is-leaving)');
        if (existing.length >= MAX_TOASTS) {
            removeToast(existing[0]);
        }

        var el = document.createElement('div');
        el.className = 'toast-item toast-item--' + type;
        el.dataset.toastState = 'open';
        el.setAttribute('role', config.role);
        el.setAttribute('aria-atomic', 'true');

        var icon = document.createElement('span');
        icon.className = 'toast-icon';
        icon.innerHTML = ICONS[config.icon] || ICONS.info;

        var body = document.createElement('div');
        body.className = 'toast-message';
        body.textContent = text;

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast-close';
        close.setAttribute('aria-label', 'Tutup notifikasi');
        close.innerHTML = CLOSE_ICON;

        var progress = document.createElement('span');
        progress.className = 'toast-progress';
        progress.setAttribute('aria-hidden', 'true');
        progress.style.animationDuration = duration + 'ms';

        el.appendChild(icon);
        el.appendChild(body);
        el.appendChild(close);
        el.appendChild(progress);
        root.appendChild(el);

        // Force reflow agar transisi masuk berjalan.
        void el.offsetWidth;
        el.classList.add('is-visible');

        var remaining = duration;
        var startedAt = Date.now();

        function schedule(ms) {
            if (el._toastTimer) clearTimeout(el._toastTimer);
            el._toastTimer = window.setTimeout(function () {
                removeToast(el);
            }, ms);
        }

        function pause() {
            if (el.dataset.toastState !== 'open') return;
            clearTimeout(el._toastTimer);
            el._toastTimer = null;
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
            el.classList.add('is-paused');
        }

        function resume() {
            if (el.dataset.toastState !== 'open') return;
            el.classList.remove('is-paused');
            startedAt = Date.now();
            schedule(remaining);
        }

        close.addEventListener('click', function () {
            removeToast(el);
        });

        el.addEventListener('mouseenter', pause);
        el.addEventListener('mouseleave', resume);
        el.addEventListener('focusin', pause);
        el.addEventListener('focusout', function (event) {
            if (!el.contains(event.relatedTarget)) resume();
        });

        schedule(duration);

        return {
            element: el,
            dismiss: function () {
                removeToast(el);
            },
        };
    }

    function dismissAll() {
        var root = document.getElementById(ROOT_ID);
        if (!root) return;

        Array.prototype.slice.call(root.querySelectorAll('.toast-item')).forEach(function (el) {
            removeToast(el);
        });
    }

    window.Toast = {
        defaults: {
            statusDuration: TYPES.status.duration,
            errorDuration: TYPES.error.duration,
        },
        show: show,
        status: function (message, options) {
            return show('status', message, options);
        },
        success: function (message, options) {
            return show('success', message, options);
        },
        error: function (message, options) {
            return show('error', message, options);
        },
        warning: function (message, options) {
            return show('warning', message, options);
        },
        info: function (message, options) {
            return show('info', message, options);
        },
        dismissAll: dismissAll,
    };
})();
