@props([
    'userId' => null,
    'userAccent' => null,
    'userMode' => null,
    'userStyle' => null,
])
{{-- Universal Realtime CRM Theme & Dynamic Logo Recoloring Engine --}}
<script>
(function() {
    // 1. Instant Synchronous Early Theme Hydration before any CSS or DOM rendering
    try {
        let early = null;
        @if(auth()->check())
            early = localStorage.getItem('crm_mode_user_{{ auth()->id() }}');
        @endif
        if (!early) early = localStorage.getItem('crm_mode');
        if (!early) early = localStorage.getItem('theme');
        if (!early) {
            const m = document.cookie.match('(^|;) ?crm_mode=([^;]*)(;|$)');
            if (m) early = decodeURIComponent(m[2]);
        }
        if (!early) {
            early = {!! json_encode($userMode ?? (auth()->check() ? auth()->user()->theme_mode : null)) !!};
        }

        if (early === 'night' || early === 'dark') {
            document.documentElement.classList.add('dark'); document.documentElement.setAttribute('data-theme', 'dark');
        } else if (early === 'day' || early === 'light') {
            document.documentElement.classList.remove('dark'); document.documentElement.setAttribute('data-theme', 'light');
        } else if (early === 'auto') {
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark'); document.documentElement.setAttribute('data-theme', 'dark');
            } else {
                document.documentElement.classList.remove('dark'); document.documentElement.setAttribute('data-theme', 'light');
            }
        }

        // Early form border color hydration: tracks active user theme accent
        let earlyAccent = null;
        @if(auth()->check())
            earlyAccent = localStorage.getItem('crm_accent_user_{{ auth()->id() }}');
        @endif
        if (!earlyAccent) earlyAccent = localStorage.getItem('crm_accent');
        if (!earlyAccent) earlyAccent = {!! json_encode($userAccent ?? (auth()->check() ? auth()->user()->theme_accent : null)) !!} || '#2563EB';

        let earlyFormBorder = null;
        @if(auth()->check())
            earlyFormBorder = localStorage.getItem('crm_form_border_user_{{ auth()->id() }}');
        @endif
        if (!earlyFormBorder) earlyFormBorder = localStorage.getItem('crm_form_border_color');
        if (!earlyFormBorder || earlyFormBorder === '#2ba000') earlyFormBorder = earlyAccent;

        const crmLightenDarkHex = function(inputHex) {
            let clean = String(inputHex || '#2563EB').trim().replace('#', '');
            if (clean.length === 3) clean = clean.split('').map(function(c) { return c + c; }).join('');
            let num = parseInt(clean, 16);
            if (isNaN(num)) return { hex: '#2563EB', rgb: '37, 99, 235' };
            let r = (num >> 16) & 255, g = (num >> 8) & 255, b = num & 255;
            let lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
            if (lum < 0.48) {
                let mix = 0.46;
                r = Math.min(255, Math.round(r + (255 - r) * mix));
                g = Math.min(255, Math.round(g + (255 - g) * mix));
                b = Math.min(255, Math.round(b + (255 - b) * mix));
            }
            let toHex = function(n) { return n.toString(16).padStart(2, '0'); };
            return {
                hex: '#' + toHex(r) + toHex(g) + toHex(b),
                rgb: r + ', ' + g + ', ' + b
            };
        };
        window.crmLightenFocusColor = crmLightenDarkHex;

        let lightenedEarly = crmLightenDarkHex(earlyFormBorder);
        document.documentElement.style.setProperty('--crm-form-border-color', lightenedEarly.hex);
        document.documentElement.style.setProperty('--crm-form-border-rgb', lightenedEarly.rgb);
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg', 'color-mix(in srgb, ' + lightenedEarly.hex + ' 14%, #ffffff)');
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg-dark', 'color-mix(in srgb, ' + lightenedEarly.hex + ' 26%, #0f172a)');
    } catch(e) {}

    // Paper is white: a page printed from dark mode (quotation, invoice, payslip) prints in the light theme
    window.addEventListener('beforeprint', function() {
        const root = document.documentElement;
        if (root.classList.contains('dark')) {
            root.dataset.printedFromDark = '1';
            root.classList.remove('dark');
            root.setAttribute('data-theme', 'light');
        }
    });
    window.addEventListener('afterprint', function() {
        const root = document.documentElement;
        if (root.dataset.printedFromDark) {
            delete root.dataset.printedFromDark;
            root.classList.add('dark');
            root.setAttribute('data-theme', 'dark');
        }
    });

    window.crmLogoCache = window.crmLogoCache || {};

    const currentUserId = {!! json_encode($userId ?? (auth()->check() ? auth()->id() : null)) !!};
    const dbAccent = {!! json_encode($userAccent ?? (auth()->check() ? auth()->user()->theme_accent : null)) !!} || '#2563eb';
    const dbMode = {!! json_encode($userMode ?? (auth()->check() ? auth()->user()->theme_mode : null)) !!} || 'night';
    const dbStyle = {!! json_encode($userStyle ?? (auth()->check() ? auth()->user()->theme_style : null)) !!} || 'lite';

    // Scoped storage keys per user to guarantee absolute isolation between users
    const accentKey = currentUserId ? ('crm_accent_user_' + currentUserId) : 'crm_accent';
    const modeKey = currentUserId ? ('crm_mode_user_' + currentUserId) : 'crm_mode';
    const styleKey = currentUserId ? ('crm_theme_style_user_' + currentUserId) : 'crm_theme_style';
    const formBorderKey = currentUserId ? ('crm_form_border_user_' + currentUserId) : 'crm_form_border_color';

    window.crmCurrentUserId = currentUserId;
    window.crmAccentStorageKey = accentKey;
    window.crmModeStorageKey = modeKey;
    window.crmStyleStorageKey = styleKey;
    window.crmFormBorderStorageKey = formBorderKey;
    window.crmUserDefaultAccent = dbAccent;

    // Changeable Form Elements Border & Outline Color Engine (Auto-lightens dark colors for crisp focus & dropdown highlights)
    window.setFormBorderColor = function(hex, persist = true) {
        if (!hex) hex = window.crmActiveAccent || dbAccent || '#2563EB';
        hex = hex.trim();
        const lightened = (typeof window.crmLightenFocusColor === 'function')
            ? window.crmLightenFocusColor(hex)
            : { hex: hex, rgb: '37, 99, 235' };
        const effectiveHex = lightened.hex;
        const effectiveRgb = lightened.rgb;

        document.documentElement.style.setProperty('--crm-form-border-color', effectiveHex);
        document.documentElement.style.setProperty('--crm-form-border-rgb', effectiveRgb);
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg', `color-mix(in srgb, ${effectiveHex} 14%, #ffffff)`);
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg-dark', `color-mix(in srgb, ${effectiveHex} 26%, #0f172a)`);

        if (persist) {
            try {
                localStorage.setItem(formBorderKey, hex);
                localStorage.setItem('crm_form_border_color', hex);
            } catch(e) {}
        }

        let borderStyleEl = document.getElementById('crm-dynamic-form-border-overrides');
        if (!borderStyleEl) {
            borderStyleEl = document.createElement('style');
            borderStyleEl.id = 'crm-dynamic-form-border-overrides';
            (document.head || document.documentElement).appendChild(borderStyleEl);
        }
        borderStyleEl.textContent = `
            :root {
                --crm-form-border-color: ${effectiveHex} !important;
                --crm-form-border-rgb: ${effectiveRgb} !important;
                --crm-dropdown-highlight-bg: color-mix(in srgb, ${effectiveHex} 14%, #ffffff) !important;
                --crm-dropdown-highlight-bg-dark: color-mix(in srgb, ${effectiveHex} 26%, #0f172a) !important;
            }
        `;

        window.dispatchEvent(new CustomEvent('crm:form-border-changed', { detail: { color: hex, effectiveColor: effectiveHex } }));
    };

    window.getFormBorderColor = function() {
        return getComputedStyle(document.documentElement).getPropertyValue('--crm-form-border-color').trim() || window.crmActiveAccent || dbAccent || '#2563eb';
    };

    window.resetFormBorderColor = function() {
        window.setFormBorderColor(window.crmActiveAccent || dbAccent || '#2563eb', true);
    };

    // Official Corporate Brand Logo Manager for Precision IT Systems
    window.recolorCrmBrandLogo = function(hex) {
        // Keep official Precision IT Systems logo intact across all theme accents.
        // Update favicon link to official logo if present.
        const favicon = document.querySelector('link[rel="icon"], link[rel="shortcut icon"]');
        if (favicon && !favicon.href.includes('favicon.ico') && !favicon.href.includes('favicon.png')) {
            favicon.href = '/favicon.ico';
        }
    };

    // Universal Global Accent Injector
    window.applyGlobalCrmAccent = function(hex) {
        if (!hex) hex = dbAccent || '#2563eb';
        
        let hoverHex = hex;
        let tr = 37, tg = 99, tb = 235;
        try {
            let clean = hex.replace('#', '');
            if (clean.length === 3) clean = clean.split('').map(function(c) { return c + c; }).join('');
            let num = parseInt(clean, 16);
            tr = (num >> 16) & 255;
            tg = (num >> 8) & 255;
            tb = num & 255;
            let hr = Math.max(0, tr - 25);
            let hg = Math.max(0, tg - 25);
            let hb = Math.max(0, tb - 25);
            hoverHex = '#' + ((1 << 24) + (hr << 16) + (hg << 8) + hb).toString(16).slice(1);
        } catch(e) {}

        // Deep rich header shade derived from the user's chosen accent color (keeps >= 7:1 white text contrast)
        const hdrR = Math.round(tr * 0.52 + 15 * 0.48);
        const hdrG = Math.round(tg * 0.52 + 23 * 0.48);
        const hdrB = Math.round(tb * 0.52 + 42 * 0.48);
        const headerHex = '#' + ((1 << 24) + (hdrR << 16) + (hdrG << 8) + hdrB).toString(16).slice(1);
        const headerHoverHex = '#' + ((1 << 24) + (Math.min(255, hdrR + 14) << 16) + (Math.min(255, hdrG + 14) << 8) + Math.min(255, hdrB + 14)).toString(16).slice(1);

        // The accent as text (links, accent labels): a shade that keeps 4.5:1 contrast, darker on the
        // light theme's white cards and lighter on the dark theme's #0f172a / #1e293b panels.
        const linkShade = function(towards, isReadable) {
            for (let t = 0; t <= 1.0001; t += 0.05) {
                const rgb = [tr, tg, tb].map(function(c) { return Math.round(c + (towards - c) * t); });
                const lum = rgb.map(function(c) { c /= 255; return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4); });
                if (isReadable(0.2126 * lum[0] + 0.7152 * lum[1] + 0.0722 * lum[2])) {
                    return '#' + rgb.map(function(c) { return c.toString(16).padStart(2, '0'); }).join('');
                }
            }
            return towards ? '#ffffff' : '#000000';
        };
        const linkLight = linkShade(0, function(l) { return l <= 0.16; });
        const linkDark = linkShade(255, function(l) { return l >= 0.28; });
        const linkDarkHover = linkShade(255, function(l) { return l >= 0.42; });

        window.crmActiveAccent = hex;
        document.documentElement.style.setProperty('--crm-accent', hex);
        document.documentElement.style.setProperty('--crm-accent-hover', hoverHex);
        document.documentElement.style.setProperty('--crm-accent-dark', headerHex);
        document.documentElement.style.setProperty('--crm-accent-dark-hover', headerHoverHex);
        document.documentElement.style.setProperty('--crm-accent-rgb', tr + ', ' + tg + ', ' + tb);
        const lightenedAccent = (typeof window.crmLightenFocusColor === 'function')
            ? window.crmLightenFocusColor(hex)
            : { hex: hex, rgb: tr + ', ' + tg + ', ' + tb };
        document.documentElement.style.setProperty('--crm-form-border-color', lightenedAccent.hex);
        document.documentElement.style.setProperty('--crm-form-border-rgb', lightenedAccent.rgb);
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg', `color-mix(in srgb, ${lightenedAccent.hex} 14%, #ffffff)`);
        document.documentElement.style.setProperty('--crm-dropdown-highlight-bg-dark', `color-mix(in srgb, ${lightenedAccent.hex} 26%, #0f172a)`);

        try {
            localStorage.setItem(formBorderKey, hex);
            localStorage.setItem('crm_form_border_color', hex);
        } catch(e) {}

        let borderStyleEl = document.getElementById('crm-dynamic-form-border-overrides');
        if (borderStyleEl) {
            borderStyleEl.textContent = `
                :root {
                    --crm-form-border-color: ${lightenedAccent.hex} !important;
                    --crm-form-border-rgb: ${lightenedAccent.rgb} !important;
                    --crm-dropdown-highlight-bg: color-mix(in srgb, ${lightenedAccent.hex} 14%, #ffffff) !important;
                    --crm-dropdown-highlight-bg-dark: color-mix(in srgb, ${lightenedAccent.hex} 26%, #0f172a) !important;
                }
            `;
        }
        window.dispatchEvent(new CustomEvent('crm:form-border-changed', { detail: { color: hex } }));

        let styleEl = document.getElementById('crm-dynamic-theme-overrides');
        if (!styleEl) {
            styleEl = document.createElement('style');
            styleEl.id = 'crm-dynamic-theme-overrides';
        }
        if (document.body) {
            document.body.appendChild(styleEl);
        } else if (document.head) {
            document.head.appendChild(styleEl);
        }

        styleEl.textContent = `
            :root {
                --crm-accent: ${hex} !important;
                --crm-accent-hover: ${hoverHex} !important;
                --crm-accent-shadow: rgba(${tr}, ${tg}, ${tb}, 0.25) !important;
                --crm-accent-rgb: ${tr}, ${tg}, ${tb} !important;
                --crm-accent-soft: rgba(${tr}, ${tg}, ${tb}, 0.12) !important;
                --crm-accent-border: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                --crm-form-border-color: ${lightenedAccent.hex} !important;
                --crm-form-border-rgb: ${lightenedAccent.rgb} !important;
                --crm-dropdown-highlight-bg: color-mix(in srgb, ${lightenedAccent.hex} 14%, #ffffff) !important;
                --crm-dropdown-highlight-bg-dark: color-mix(in srgb, ${lightenedAccent.hex} 26%, #0f172a) !important;
                --brand-blue: ${hex} !important;
                --brand-blue-hover: ${hoverHex} !important;
                --primary-btn-bg: ${hex} !important;
                --color-blue-600: ${hex} !important;
                --color-blue-700: ${hoverHex} !important;
                --color-indigo-600: ${hex} !important;
                --color-indigo-700: ${hoverHex} !important;
                --ld-accent: ${hex} !important;
                --ld-accent-hover: ${hoverHex} !important;
                --ld-accent-soft: rgba(${tr}, ${tg}, ${tb}, 0.14) !important;
                --link-color: ${linkLight} !important;
                --link-hover: ${hoverHex} !important;
            }
            html.dark {
                --link-color: ${linkDark} !important;
                --link-hover: ${linkDarkHover} !important;
            }

            /* Brand Logo: PRECISION wordmark mask dynamically recolored */
            .crm-brand-logo .crm-logo-prec-mask {
                background-color: ${hex} !important;
            }

            /* Dynamic Theme-Aware Modal Headers, Scanner Headers, Table Headers & Accent Buttons (All Users & Modules) */
            .bg-\[\#0F2952\],
            .crm-themed-header {
                background-color: ${headerHex} !important;
            }
            .bg-\[\#0F2952\]:hover,
            .hover\:bg-\[\#14376E\]:hover {
                background-color: ${headerHoverHex} !important;
            }
            .bg-\[\#1453B8\],
            .crm-themed-btn {
                background-color: ${hex} !important;
                border-color: ${hoverHex} !important;
                color: #ffffff !important;
            }
            .bg-\[\#1453B8\]:hover,
            .hover\:bg-\[\#0F4398\]:hover,
            .crm-themed-btn:hover {
                background-color: ${hoverHex} !important;
            }
            .text-\[\#1453B8\],
            .text-\[\#0F2952\] {
                color: ${hex} !important;
            }
            html.dark .text-\[\#1453B8\],
            html.dark .text-\[\#0F2952\] {
                color: ${linkDark} !important;
            }
            
            /* 1. BRAND WORDMARK: Precision IT [Systems] */
            .crm-brand-accent-text,
            .crm-brand-accent-text * {
                color: ${hex} !important;
            }

            /* 2. USER AVATAR & HEADER BADGES (Clean solid flat single color) */
            .crm-user-avatar-badge,
            .crm-user-avatar,
            .crm-brand-tile,
            button[aria-label="User account menu"] {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                color: #ffffff !important;
                box-shadow: none !important;
            }

            /* Clean Outline Icon System: Proper size, linear stroke, no color boxes or shades */
            aside nav svg,
            .stat-card svg {
                stroke-width: 1.8 !important;
            }
            .card-icon,
            .crm-customer-icon-box {
                background: transparent !important;
                background-color: transparent !important;
                border: none !important;
                box-shadow: none !important;
                color: #475569 !important;
            }
            html.dark .card-icon,
            html.dark .crm-customer-icon-box {
                background: transparent !important;
                background-color: transparent !important;
                border: none !important;
                box-shadow: none !important;
                color: #94a3b8 !important;
            }

            /* 4. ALL MODULE PRIMARY ACTION BUTTONS (+ New, Create, Schedule, Save, Submit, Checkout) */
            button.bg-blue-600,
            button[class*="bg-blue-600"],
            a.bg-blue-600,
            a[class*="bg-blue-600"],
            button.bg-blue-600 *,
            button[class*="bg-blue-600"] *,
            a.bg-blue-600 *,
            a[class*="bg-blue-600"] *,
            button.bg-blue-600 svg,
            button[class*="bg-blue-600"] svg,
            a.bg-blue-600 svg,
            a[class*="bg-blue-600"] svg,
            .btn-primary svg,
            .crm-btn-primary svg {
                color: #ffffff !important;
                stroke: #ffffff !important;
            }
            button.bg-blue-600,
            button[class*="bg-blue-600"],
            a.bg-blue-600,
            a[class*="bg-blue-600"],
            button[class*="bg-[#2563eb]"],
            a[class*="bg-[#2563eb]"],
            button[class*="bg-blue-700"],
            a[class*="bg-blue-700"],
            .btn-primary,
            button.btn-primary,
            a.btn-primary,
            .btn-blue,
            button.btn-blue,
            a.btn-blue,
            .btn-amber,
            button.btn-amber,
            a.btn-amber,
            .crm-btn-primary,
            button.crm-btn-primary,
            a.crm-btn-primary,
            .crm-customer-action-btn,
            button.crm-customer-action-btn,
            a.crm-customer-action-btn,
            .crm-customer-header-action,
            a.crm-customer-header-action,
            .crm-hub-primary-btn,
            button.crm-hub-primary-btn,
            a.crm-hub-primary-btn,
            .modal-confirm-btn,
            button.btn-confirm,
            a[href*="export-pdf"].btn-primary,
            a.btn-primary,
            a.crm-btn-primary,
            a[href*="payment/checkout"],
            .bg-brand-600,
            a.bg-brand-600,
            button.bg-brand-600,
            button[onclick*="siteSurveyBookingModal"],
            button[onclick*="amcRenewalModal"] {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                border: 1px solid ${hex} !important;
                color: #ffffff !important;
                box-shadow: none !important;
            }

            .btn-primary *:not(svg):not(path),
            .crm-btn-primary *:not(svg):not(path),
            .btn-amber *:not(svg):not(path),
            button.bg-blue-600 *:not(svg):not(path),
            a.bg-blue-600 *:not(svg):not(path),
            button[class*="bg-blue-600"] *:not(svg):not(path),
            a[class*="bg-blue-600"] *:not(svg):not(path) {
                color: #ffffff !important;
            }

            /* White / Light-background & secondary outline icons in LIGHT MODE ONLY (never override solid/colored buttons or dark mode) */
            html:not(.dark) :is(
                button.btn-icon, a.btn-icon,
                button.btn-secondary, a.btn-secondary,
                button[class^="bg-white"], button[class*=" bg-white"],
                a[class^="bg-white"], a[class*=" bg-white"],
                button[class^="bg-slate-50"], button[class*=" bg-slate-50"],
                button[class^="bg-slate-100"], button[class*=" bg-slate-100"],
                a[class^="bg-slate-50"], a[class*=" bg-slate-50"],
                a[class^="bg-slate-100"], a[class*=" bg-slate-100"],
                .ld-outline, .crm-label, label, .tech-icon-btn
            ):not(.btn-primary):not(.crm-btn-primary):not(.crm-hub-primary-btn):not(.btn-blue):not(.btn-green):not(.btn-red):not(.btn-amber):not(.btn-touch-primary):not(.crm-active-link):not(.tab-btn-active):not(.modal-confirm-btn):not(.btn-confirm):not([class^="bg-blue-6"]):not([class*=" bg-blue-6"]):not([class^="bg-blue-7"]):not([class*=" bg-blue-7"]):not([class^="bg-emerald-6"]):not([class*=" bg-emerald-6"]):not([class^="bg-slate-8"]):not([class*=" bg-slate-8"]):not([class^="bg-slate-9"]):not([class*=" bg-slate-9"]) svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-rose"]):not([class*="text-red"]),
            html:not(.dark) :is(
                button.btn-icon, a.btn-icon,
                button.btn-secondary, a.btn-secondary,
                button[class^="bg-white"], button[class*=" bg-white"],
                a[class^="bg-white"], a[class*=" bg-white"],
                button[class^="bg-slate-50"], button[class*=" bg-slate-50"],
                button[class^="bg-slate-100"], button[class*=" bg-slate-100"],
                a[class^="bg-slate-50"], a[class*=" bg-slate-50"],
                a[class^="bg-slate-100"], a[class*=" bg-slate-100"],
                .ld-outline, .crm-label, label, .tech-icon-btn
            ):not(.btn-primary):not(.crm-btn-primary):not(.crm-hub-primary-btn):not(.btn-blue):not(.btn-green):not(.btn-red):not(.btn-amber):not(.btn-touch-primary):not(.crm-active-link):not(.tab-btn-active):not(.modal-confirm-btn):not(.btn-confirm):not([class^="bg-blue-6"]):not([class*=" bg-blue-6"]):not([class^="bg-blue-7"]):not([class*=" bg-blue-7"]):not([class^="bg-emerald-6"]):not([class*=" bg-emerald-6"]):not([class^="bg-slate-8"]):not([class*=" bg-slate-8"]):not([class^="bg-slate-9"]):not([class*=" bg-slate-9"]) svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-rose"]):not([class*="text-red"]) * {
                stroke: #000000 !important;
                color: #000000 !important;
            }

            /* UNIVERSAL WHITE TEXT & WHITE SVG ICONS ON ALL SOLID / COLORED / ACCENT BUTTONS (Light & Dark, Webpage & App) */
            :is(
                .btn-primary, .crm-btn-primary, .crm-hub-primary-btn, .btn-blue, .btn-green, .btn-red, .btn-amber,
                .btn-touch-primary, .tab-btn-active, .modal-confirm-btn, .btn-confirm,
                .crm-customer-action-btn, .crm-customer-header-action,
                button[class^="bg-brand-6"], button[class*=" bg-brand-6"], a[class^="bg-brand-6"], a[class*=" bg-brand-6"],
                button[class^="bg-blue-6"], button[class*=" bg-blue-6"], button[class^="bg-blue-7"], button[class*=" bg-blue-7"], a[class^="bg-blue-6"], a[class*=" bg-blue-6"], a[class^="bg-blue-7"], a[class*=" bg-blue-7"],
                button[class^="bg-emerald-6"], button[class*=" bg-emerald-6"], button[class^="bg-emerald-7"], button[class*=" bg-emerald-7"], a[class^="bg-emerald-6"], a[class*=" bg-emerald-6"], a[class^="bg-emerald-7"], a[class*=" bg-emerald-7"],
                button[class^="bg-green-6"], button[class*=" bg-green-6"], button[class^="bg-green-7"], button[class*=" bg-green-7"], a[class^="bg-green-6"], a[class*=" bg-green-6"], a[class^="bg-green-7"], a[class*=" bg-green-7"],
                button[class^="bg-indigo-6"], button[class*=" bg-indigo-6"], button[class^="bg-indigo-7"], button[class*=" bg-indigo-7"], a[class^="bg-indigo-6"], a[class*=" bg-indigo-6"], a[class^="bg-indigo-7"], a[class*=" bg-indigo-7"],
                button[class^="bg-sky-6"], button[class*=" bg-sky-6"], button[class^="bg-sky-7"], button[class*=" bg-sky-7"], a[class^="bg-sky-6"], a[class*=" bg-sky-6"], a[class^="bg-sky-7"], a[class*=" bg-sky-7"],
                button[class^="bg-rose-6"], button[class*=" bg-rose-6"], button[class^="bg-rose-7"], button[class*=" bg-rose-7"], a[class^="bg-rose-6"], a[class*=" bg-rose-6"], a[class^="bg-rose-7"], a[class*=" bg-rose-7"],
                button[class^="bg-red-6"], button[class*=" bg-red-6"], button[class^="bg-red-7"], button[class*=" bg-red-7"], a[class^="bg-red-6"], a[class*=" bg-red-6"], a[class^="bg-red-7"], a[class*=" bg-red-7"],
                button[class^="bg-amber-6"], button[class*=" bg-amber-6"], button[class^="bg-amber-7"], button[class*=" bg-amber-7"], a[class^="bg-amber-6"], a[class*=" bg-amber-6"], a[class^="bg-amber-7"], a[class*=" bg-amber-7"],
                button[class^="bg-purple-6"], button[class*=" bg-purple-6"], button[class^="bg-purple-7"], button[class*=" bg-purple-7"], a[class^="bg-purple-6"], a[class*=" bg-purple-6"], a[class^="bg-purple-7"], a[class*=" bg-purple-7"],
                button[class^="bg-teal-6"], button[class*=" bg-teal-6"], button[class^="bg-teal-7"], button[class*=" bg-teal-7"], a[class^="bg-teal-6"], a[class*=" bg-teal-6"], a[class^="bg-teal-7"], a[class*=" bg-teal-7"],
                button[class^="bg-slate-8"], button[class*=" bg-slate-8"], button[class^="bg-slate-9"], button[class*=" bg-slate-9"], a[class^="bg-slate-8"], a[class*=" bg-slate-8"], a[class^="bg-slate-9"], a[class*=" bg-slate-9"],
                button[class^="bg-[#1453B8]"], button[class*=" bg-[#1453B8]"], a[class^="bg-[#1453B8]"], a[class*=" bg-[#1453B8]"],
                button[class^="bg-[#0F2952]"], button[class*=" bg-[#0F2952]"], a[class^="bg-[#0F2952]"], a[class*=" bg-[#0F2952]"],
                button[class^="bg-[#16A34A]"], button[class*=" bg-[#16A34A]"], a[class^="bg-[#16A34A]"], a[class*=" bg-[#16A34A]"],
                button[class^="bg-[#2563eb]"], button[class*=" bg-[#2563eb]"], a[class^="bg-[#2563eb]"], a[class*=" bg-[#2563eb]"],
                button[class^="bg-[#059669]"], button[class*=" bg-[#059669]"], a[class^="bg-[#059669]"], a[class*=" bg-[#059669]"],
                button[class^="bg-[#0284c7]"], button[class*=" bg-[#0284c7]"], a[class^="bg-[#0284c7]"], a[class*=" bg-[#0284c7]"]
            ),
            :is(
                .btn-primary, .crm-btn-primary, .crm-hub-primary-btn, .btn-blue, .btn-green, .btn-red, .btn-amber,
                .btn-touch-primary, .tab-btn-active, .modal-confirm-btn, .btn-confirm,
                .crm-customer-action-btn, .crm-customer-header-action,
                button[class^="bg-brand-6"], button[class*=" bg-brand-6"], a[class^="bg-brand-6"], a[class*=" bg-brand-6"],
                button[class^="bg-blue-6"], button[class*=" bg-blue-6"], button[class^="bg-blue-7"], button[class*=" bg-blue-7"], a[class^="bg-blue-6"], a[class*=" bg-blue-6"], a[class^="bg-blue-7"], a[class*=" bg-blue-7"],
                button[class^="bg-emerald-6"], button[class*=" bg-emerald-6"], button[class^="bg-emerald-7"], button[class*=" bg-emerald-7"], a[class^="bg-emerald-6"], a[class*=" bg-emerald-6"], a[class^="bg-emerald-7"], a[class*=" bg-emerald-7"],
                button[class^="bg-green-6"], button[class*=" bg-green-6"], button[class^="bg-green-7"], button[class*=" bg-green-7"], a[class^="bg-green-6"], a[class*=" bg-green-6"], a[class^="bg-green-7"], a[class*=" bg-green-7"],
                button[class^="bg-indigo-6"], button[class*=" bg-indigo-6"], button[class^="bg-indigo-7"], button[class*=" bg-indigo-7"], a[class^="bg-indigo-6"], a[class*=" bg-indigo-6"], a[class^="bg-indigo-7"], a[class*=" bg-indigo-7"],
                button[class^="bg-sky-6"], button[class*=" bg-sky-6"], button[class^="bg-sky-7"], button[class*=" bg-sky-7"], a[class^="bg-sky-6"], a[class*=" bg-sky-6"], a[class^="bg-sky-7"], a[class*=" bg-sky-7"],
                button[class^="bg-rose-6"], button[class*=" bg-rose-6"], button[class^="bg-rose-7"], button[class*=" bg-rose-7"], a[class^="bg-rose-6"], a[class*=" bg-rose-6"], a[class^="bg-rose-7"], a[class*=" bg-rose-7"],
                button[class^="bg-red-6"], button[class*=" bg-red-6"], button[class^="bg-red-7"], button[class*=" bg-red-7"], a[class^="bg-red-6"], a[class*=" bg-red-6"], a[class^="bg-red-7"], a[class*=" bg-red-7"],
                button[class^="bg-amber-6"], button[class*=" bg-amber-6"], button[class^="bg-amber-7"], button[class*=" bg-amber-7"], a[class^="bg-amber-6"], a[class*=" bg-amber-6"], a[class^="bg-amber-7"], a[class*=" bg-amber-7"],
                button[class^="bg-purple-6"], button[class*=" bg-purple-6"], button[class^="bg-purple-7"], button[class*=" bg-purple-7"], a[class^="bg-purple-6"], a[class*=" bg-purple-6"], a[class^="bg-purple-7"], a[class*=" bg-purple-7"],
                button[class^="bg-teal-6"], button[class*=" bg-teal-6"], button[class^="bg-teal-7"], button[class*=" bg-teal-7"], a[class^="bg-teal-6"], a[class*=" bg-teal-6"], a[class^="bg-teal-7"], a[class*=" bg-teal-7"],
                button[class^="bg-slate-8"], button[class*=" bg-slate-8"], button[class^="bg-slate-9"], button[class*=" bg-slate-9"], a[class^="bg-slate-8"], a[class*=" bg-slate-8"], a[class^="bg-slate-9"], a[class*=" bg-slate-9"],
                button[class^="bg-[#1453B8]"], button[class*=" bg-[#1453B8]"], a[class^="bg-[#1453B8]"], a[class*=" bg-[#1453B8]"],
                button[class^="bg-[#0F2952]"], button[class*=" bg-[#0F2952]"], a[class^="bg-[#0F2952]"], a[class*=" bg-[#0F2952]"],
                button[class^="bg-[#16A34A]"], button[class*=" bg-[#16A34A]"], a[class^="bg-[#16A34A]"], a[class*=" bg-[#16A34A]"],
                button[class^="bg-[#2563eb]"], button[class*=" bg-[#2563eb]"], a[class^="bg-[#2563eb]"], a[class*=" bg-[#2563eb]"],
                button[class^="bg-[#059669]"], button[class*=" bg-[#059669]"], a[class^="bg-[#059669]"], a[class*=" bg-[#059669]"],
                button[class^="bg-[#0284c7]"], button[class*=" bg-[#0284c7]"], a[class^="bg-[#0284c7]"], a[class*=" bg-[#0284c7]"]
            ) *:not(svg):not(svg *) {
                color: #ffffff !important;
            }
            :is(
                .btn-primary, .crm-btn-primary, .crm-hub-primary-btn, .btn-blue, .btn-green, .btn-red, .btn-amber,
                .btn-touch-primary, .tab-btn-active, .modal-confirm-btn, .btn-confirm,
                .crm-customer-action-btn, .crm-customer-header-action,
                button[class^="bg-brand-6"], button[class*=" bg-brand-6"], a[class^="bg-brand-6"], a[class*=" bg-brand-6"],
                button[class^="bg-blue-6"], button[class*=" bg-blue-6"], button[class^="bg-blue-7"], button[class*=" bg-blue-7"], a[class^="bg-blue-6"], a[class*=" bg-blue-6"], a[class^="bg-blue-7"], a[class*=" bg-blue-7"],
                button[class^="bg-emerald-6"], button[class*=" bg-emerald-6"], button[class^="bg-emerald-7"], button[class*=" bg-emerald-7"], a[class^="bg-emerald-6"], a[class*=" bg-emerald-6"], a[class^="bg-emerald-7"], a[class*=" bg-emerald-7"],
                button[class^="bg-green-6"], button[class*=" bg-green-6"], button[class^="bg-green-7"], button[class*=" bg-green-7"], a[class^="bg-green-6"], a[class*=" bg-green-6"], a[class^="bg-green-7"], a[class*=" bg-green-7"],
                button[class^="bg-indigo-6"], button[class*=" bg-indigo-6"], button[class^="bg-indigo-7"], button[class*=" bg-indigo-7"], a[class^="bg-indigo-6"], a[class*=" bg-indigo-6"], a[class^="bg-indigo-7"], a[class*=" bg-indigo-7"],
                button[class^="bg-sky-6"], button[class*=" bg-sky-6"], button[class^="bg-sky-7"], button[class*=" bg-sky-7"], a[class^="bg-sky-6"], a[class*=" bg-sky-6"], a[class^="bg-sky-7"], a[class*=" bg-sky-7"],
                button[class^="bg-rose-6"], button[class*=" bg-rose-6"], button[class^="bg-rose-7"], button[class*=" bg-rose-7"], a[class^="bg-rose-6"], a[class*=" bg-rose-6"], a[class^="bg-rose-7"], a[class*=" bg-rose-7"],
                button[class^="bg-red-6"], button[class*=" bg-red-6"], button[class^="bg-red-7"], button[class*=" bg-red-7"], a[class^="bg-red-6"], a[class*=" bg-red-6"], a[class^="bg-red-7"], a[class*=" bg-red-7"],
                button[class^="bg-amber-6"], button[class*=" bg-amber-6"], button[class^="bg-amber-7"], button[class*=" bg-amber-7"], a[class^="bg-amber-6"], a[class*=" bg-amber-6"], a[class^="bg-amber-7"], a[class*=" bg-amber-7"],
                button[class^="bg-purple-6"], button[class*=" bg-purple-6"], button[class^="bg-purple-7"], button[class*=" bg-purple-7"], a[class^="bg-purple-6"], a[class*=" bg-purple-6"], a[class^="bg-purple-7"], a[class*=" bg-purple-7"],
                button[class^="bg-teal-6"], button[class*=" bg-teal-6"], button[class^="bg-teal-7"], button[class*=" bg-teal-7"], a[class^="bg-teal-6"], a[class*=" bg-teal-6"], a[class^="bg-teal-7"], a[class*=" bg-teal-7"],
                button[class^="bg-slate-8"], button[class*=" bg-slate-8"], button[class^="bg-slate-9"], button[class*=" bg-slate-9"], a[class^="bg-slate-8"], a[class*=" bg-slate-8"], a[class^="bg-slate-9"], a[class*=" bg-slate-9"],
                button[class^="bg-[#1453B8]"], button[class*=" bg-[#1453B8]"], a[class^="bg-[#1453B8]"], a[class*=" bg-[#1453B8]"],
                button[class^="bg-[#0F2952]"], button[class*=" bg-[#0F2952]"], a[class^="bg-[#0F2952]"], a[class*=" bg-[#0F2952]"],
                button[class^="bg-[#16A34A]"], button[class*=" bg-[#16A34A]"], a[class^="bg-[#16A34A]"], a[class*=" bg-[#16A34A]"],
                button[class^="bg-[#2563eb]"], button[class*=" bg-[#2563eb]"], a[class^="bg-[#2563eb]"], a[class*=" bg-[#2563eb]"],
                button[class^="bg-[#059669]"], button[class*=" bg-[#059669]"], a[class^="bg-[#059669]"], a[class*=" bg-[#059669]"],
                button[class^="bg-[#0284c7]"], button[class*=" bg-[#0284c7]"], a[class^="bg-[#0284c7]"], a[class*=" bg-[#0284c7]"]
            ) svg,
            :is(
                .btn-primary, .crm-btn-primary, .crm-hub-primary-btn, .btn-blue, .btn-green, .btn-red, .btn-amber,
                .btn-touch-primary, .tab-btn-active, .modal-confirm-btn, .btn-confirm,
                .crm-customer-action-btn, .crm-customer-header-action,
                button[class^="bg-brand-6"], button[class*=" bg-brand-6"], a[class^="bg-brand-6"], a[class*=" bg-brand-6"],
                button[class^="bg-blue-6"], button[class*=" bg-blue-6"], button[class^="bg-blue-7"], button[class*=" bg-blue-7"], a[class^="bg-blue-6"], a[class*=" bg-blue-6"], a[class^="bg-blue-7"], a[class*=" bg-blue-7"],
                button[class^="bg-emerald-6"], button[class*=" bg-emerald-6"], button[class^="bg-emerald-7"], button[class*=" bg-emerald-7"], a[class^="bg-emerald-6"], a[class*=" bg-emerald-6"], a[class^="bg-emerald-7"], a[class*=" bg-emerald-7"],
                button[class^="bg-green-6"], button[class*=" bg-green-6"], button[class^="bg-green-7"], button[class*=" bg-green-7"], a[class^="bg-green-6"], a[class*=" bg-green-6"], a[class^="bg-green-7"], a[class*=" bg-green-7"],
                button[class^="bg-indigo-6"], button[class*=" bg-indigo-6"], button[class^="bg-indigo-7"], button[class*=" bg-indigo-7"], a[class^="bg-indigo-6"], a[class*=" bg-indigo-6"], a[class^="bg-indigo-7"], a[class*=" bg-indigo-7"],
                button[class^="bg-sky-6"], button[class*=" bg-sky-6"], button[class^="bg-sky-7"], button[class*=" bg-sky-7"], a[class^="bg-sky-6"], a[class*=" bg-sky-6"], a[class^="bg-sky-7"], a[class*=" bg-sky-7"],
                button[class^="bg-rose-6"], button[class*=" bg-rose-6"], button[class^="bg-rose-7"], button[class*=" bg-rose-7"], a[class^="bg-rose-6"], a[class*=" bg-rose-6"], a[class^="bg-rose-7"], a[class*=" bg-rose-7"],
                button[class^="bg-red-6"], button[class*=" bg-red-6"], button[class^="bg-red-7"], button[class*=" bg-red-7"], a[class^="bg-red-6"], a[class*=" bg-red-6"], a[class^="bg-red-7"], a[class*=" bg-red-7"],
                button[class^="bg-amber-6"], button[class*=" bg-amber-6"], button[class^="bg-amber-7"], button[class*=" bg-amber-7"], a[class^="bg-amber-6"], a[class*=" bg-amber-6"], a[class^="bg-amber-7"], a[class*=" bg-amber-7"],
                button[class^="bg-purple-6"], button[class*=" bg-purple-6"], button[class^="bg-purple-7"], button[class*=" bg-purple-7"], a[class^="bg-purple-6"], a[class*=" bg-purple-6"], a[class^="bg-purple-7"], a[class*=" bg-purple-7"],
                button[class^="bg-teal-6"], button[class*=" bg-teal-6"], button[class^="bg-teal-7"], button[class*=" bg-teal-7"], a[class^="bg-teal-6"], a[class*=" bg-teal-6"], a[class^="bg-teal-7"], a[class*=" bg-teal-7"],
                button[class^="bg-slate-8"], button[class*=" bg-slate-8"], button[class^="bg-slate-9"], button[class*=" bg-slate-9"], a[class^="bg-slate-8"], a[class*=" bg-slate-8"], a[class^="bg-slate-9"], a[class*=" bg-slate-9"],
                button[class^="bg-[#1453B8]"], button[class*=" bg-[#1453B8]"], a[class^="bg-[#1453B8]"], a[class*=" bg-[#1453B8]"],
                button[class^="bg-[#0F2952]"], button[class*=" bg-[#0F2952]"], a[class^="bg-[#0F2952]"], a[class*=" bg-[#0F2952]"],
                button[class^="bg-[#16A34A]"], button[class*=" bg-[#16A34A]"], a[class^="bg-[#16A34A]"], a[class*=" bg-[#16A34A]"],
                button[class^="bg-[#2563eb]"], button[class*=" bg-[#2563eb]"], a[class^="bg-[#2563eb]"], a[class*=" bg-[#2563eb]"],
                button[class^="bg-[#059669]"], button[class*=" bg-[#059669]"], a[class^="bg-[#059669]"], a[class*=" bg-[#059669]"],
                button[class^="bg-[#0284c7]"], button[class*=" bg-[#0284c7]"], a[class^="bg-[#0284c7]"], a[class*=" bg-[#0284c7]"]
            ) svg * {
                color: #ffffff !important;
                stroke: #ffffff !important;
            }

            /* Dark Mode Button Icons: Clean Luminous White & Light Slate (Never invisible black) */
            html.dark .btn-primary svg,
            html.dark button.bg-blue-600 svg,
            html.dark a.bg-blue-600 svg,
            html.dark button[class*="bg-blue-600"] svg,
            html.dark a[class*="bg-blue-600"] svg,
            html.dark .btn-primary-login svg,
            html.dark button[type="submit"] svg {
                stroke: #ffffff !important;
                color: #ffffff !important;
                fill: none !important;
            }
            html.dark .btn-primary svg *,
            html.dark button.bg-blue-600 svg *,
            html.dark a.bg-blue-600 svg *,
            html.dark .btn-primary-login svg * {
                stroke: #ffffff !important;
                fill: none !important;
            }

            html.dark .btn-secondary svg,
            html.dark .tab-btn svg,
            html.dark .tech-card a svg,
            html.dark .tech-card button svg,
            html.dark a.btn-secondary svg,
            html.dark .crm-label svg,
            html.dark label svg,
            html.dark a[href^="tel:"] svg,
            html.dark a[href*="maps"] svg,
            html.dark a[title*="Call"] svg,
            html.dark a[title*="Map"] svg,
            html.dark svg.text-black,
            html.dark svg[class*="text-black"],
            html.dark svg[stroke="#000000"],
            html.dark svg[stroke="#000"],
            html.dark svg[stroke="black"],
            html.dark .inline-flex svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]),
            html.dark a svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]):not(.crm-brand-logo svg):not(.theme-toggle svg),
            html.dark button svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]):not(.crm-brand-logo svg):not(.theme-toggle svg),
            html.dark table td svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-rose"]):not([class*="text-amber"]):not([class*="text-green"]),
            html.dark .detail-table svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-rose"]):not([class*="text-amber"]):not([class*="text-green"]) {
                stroke: #e2e8f0 !important;
                color: #e2e8f0 !important;
                fill: none !important;
            }
            html.dark .btn-secondary svg *,
            html.dark .tab-btn svg *,
            html.dark .tech-card a svg *,
            html.dark .tech-card button svg *,
            html.dark .crm-label svg *,
            html.dark label svg *,
            html.dark a[href^="tel:"] svg *,
            html.dark a[href*="maps"] svg *,
            html.dark a[title*="Call"] svg *,
            html.dark a[title*="Map"] svg *,
            html.dark svg.text-black *,
            html.dark svg[class*="text-black"] *,
            html.dark svg[stroke="#000000"] *,
            html.dark svg[stroke="#000"] *,
            html.dark svg[stroke="black"] *,
            html.dark .inline-flex svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]) *,
            html.dark a svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]):not(.crm-brand-logo svg):not(.theme-toggle svg) *,
            html.dark button svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-blue"]):not([class*="text-indigo"]):not(.crm-brand-logo svg):not(.theme-toggle svg) *,
            html.dark table td svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-rose"]):not([class*="text-amber"]):not([class*="text-green"]) *,
            html.dark .detail-table svg:not(.icon-solid):not([class*="text-emerald"]):not([class*="text-rose"]):not([class*="text-amber"]):not([class*="text-green"]) * {
                stroke: #e2e8f0 !important;
                fill: none !important;
            }

            /* Absolute Dark Mode Call & Action SVG Visibility (Always luminous currentColor, never dark/black) */
            html.dark a[href^="tel:"] svg,
            html.dark a[title*="Call"] svg,
            html.dark a[title*="Call Technician"] svg,
            html.dark a[href*="maps"] svg,
            html.dark a[title*="Map"] svg {
                stroke: currentColor !important;
                color: inherit !important;
                fill: none !important;
            }
            html.dark a[href^="tel:"] svg *,
            html.dark a[title*="Call"] svg *,
            html.dark a[title*="Call Technician"] svg *,
            html.dark a[href*="maps"] svg *,
            html.dark a[title*="Map"] svg * {
                stroke: currentColor !important;
                fill: none !important;
            }

            html.dark .theme-toggle svg {
                stroke: #fbbf24 !important;
                color: #fbbf24 !important;
            }
            html.dark .theme-toggle svg circle {
                fill: #fbbf24 !important;
                stroke: #fbbf24 !important;
            }

            /* Universal Center-Aligned Button Fonts & Directional Border Guards */
            .btn-secondary,
            .crm-btn-secondary,
            a.btn-secondary,
            .btn-primary,
            .crm-btn-primary,
            a.btn-primary {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
                gap: 0.5rem !important;
            }
            .border-b { border-bottom-width: 1px !important; border-top-width: 0 !important; border-left-width: 0 !important; border-right-width: 0 !important; }
            .border-t { border-top-width: 1px !important; border-bottom-width: 0 !important; border-left-width: 0 !important; border-right-width: 0 !important; }
            .border-l { border-left-width: 1px !important; border-top-width: 0 !important; border-bottom-width: 0 !important; border-right-width: 0 !important; }
            .border-r { border-right-width: 1px !important; border-top-width: 0 !important; border-bottom-width: 0 !important; border-left-width: 0 !important; }
            .border-0, .border-none { border-width: 0 !important; }

            /* Universal Strict SVG Dimension Guards (Never allow oversized SVGs) */
            label svg,
            .crm-label svg,
            form label svg,
            .form-group label svg {
                width: 14px !important;
                height: 14px !important;
                max-width: 14px !important;
                max-height: 14px !important;
                min-width: 14px !important;
                min-height: 14px !important;
                display: inline-block !important;
                vertical-align: -2px !important;
                flex-shrink: 0 !important;
            }
            button:not(.crm-brand-tile):not([aria-label="User account menu"]) svg,
            a.btn-secondary svg,
            a.btn-primary svg,
            .btn-secondary svg,
            .btn-primary svg,
            .crm-btn-primary svg,
            .crm-btn-secondary svg {
                width: 15px !important;
                height: 15px !important;
                max-width: 15px !important;
                max-height: 15px !important;
                min-width: 15px !important;
                min-height: 15px !important;
                flex-shrink: 0 !important;
            }
            /* Universal Modal SVG and Container View Guards */
            [x-show*="modal"] svg:not(.crm-brand-tile),
            [x-show*="Modal"] svg:not(.crm-brand-tile),
            .modal-container svg:not(.crm-brand-tile) {
                max-width: 24px !important;
                max-height: 24px !important;
            }
            [x-show*="Modal"] div:not([class*="rounded-2xl"]):not([class*="rounded-xl"]):not([class*="rounded-lg"]):not(.crm-input):not(.ts-control):not(.ts-dropdown):not([class*="border-b"]):not([class*="border-t"]):not([class*="border-l"]):not([class*="border-r"]):not(input):not(select):not(textarea):not(button):not(a),
            [x-show*="modal"] div:not([class*="rounded-2xl"]):not([class*="rounded-xl"]):not([class*="rounded-lg"]):not(.crm-input):not(.ts-control):not(.ts-dropdown):not([class*="border-b"]):not([class*="border-t"]):not([class*="border-l"]):not([class*="border-r"]):not(input):not(select):not(textarea):not(button):not(a) {
                border-width: 0 !important;
            }

            button.bg-blue-600:hover,
            button[class*="bg-blue-600"]:hover,
            a.bg-blue-600:hover,
            a[class*="bg-blue-600"]:hover,
            button[class*="bg-[#2563eb]"]:hover,
            a[class*="bg-[#2563eb]"]:hover,
            .btn-primary:hover,
            button.btn-primary:hover,
            a.btn-primary:hover,
            .btn-blue:hover,
            button.btn-blue:hover,
            a.btn-blue:hover,
            .btn-amber:hover,
            button.btn-amber:hover,
            a.btn-amber:hover,
            .crm-btn-primary:hover,
            button.crm-btn-primary:hover,
            a.crm-btn-primary:hover,
            .crm-customer-action-btn:hover,
            a.crm-customer-action-btn:hover,
            .crm-customer-header-action:hover,
            a.crm-customer-header-action:hover,
            .crm-hub-primary-btn:hover,
            a.crm-hub-primary-btn:hover,
            .modal-confirm-btn:hover,
            button.btn-confirm:hover,
            a[href*="payment/checkout"]:hover {
                background: ${hoverHex} !important;
                background-color: ${hoverHex} !important;
                background-image: none !important;
                border-color: ${hoverHex} !important;
                color: #ffffff !important;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1) !important;
            }

            /* Dedicated Clean Helper & Module Navigation Buttons (Add New Customer, Add New Technician) */
            .btn-subtle,
            a.btn-subtle,
            button.btn-subtle,
            a[class*="btn-subtle"],
            button[class*="btn-subtle"],
            .btn-inline-add,
            a.btn-inline-add,
            button.btn-inline-add {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                border: 1px solid ${hex} !important;
                color: #ffffff !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                padding: 0 14px !important;
                height: 32px !important;
                min-height: 32px !important;
                max-height: 32px !important;
                border-radius: 8px !important;
                font-size: 12px !important;
                font-weight: 600 !important;
                line-height: 1 !important;
                text-decoration: none !important;
                white-space: nowrap !important;
                transition: all 0.15s ease !important;
                box-shadow: none !important;
                cursor: pointer !important;
            }
            .btn-subtle:hover,
            a.btn-subtle:hover,
            button.btn-subtle:hover,
            a[class*="btn-subtle"]:hover,
            button[class*="btn-subtle"]:hover,
            .btn-inline-add:hover,
            a.btn-inline-add:hover,
            button.btn-inline-add:hover {
                background: ${hoverHex} !important;
                background-color: ${hoverHex} !important;
                color: #ffffff !important;
                border-color: ${hoverHex} !important;
            }
            .btn-subtle *,
            a.btn-subtle *,
            button.btn-subtle *,
            a[class*="btn-subtle"] *,
            button[class*="btn-subtle"] *,
            .btn-inline-add *,
            a.btn-inline-add *,
            button.btn-inline-add * {
                color: #ffffff !important;
                font-weight: 600 !important;
            }


            /* 5. ALL MODULE SEARCH & FILTER BUTTONS */
            .btn-search,
            button.btn-search,
            .btn-filter,
            button.btn-filter,
            a.btn-filter,
            .btn-adjust,
            button.btn-adjust,
            a.btn-adjust,
            button[onclick*="search"],
            button[onclick*="Search"],
            button[onclick*="filter"],
            button[onclick*="Filter"],
            button[onclick*="filterLeads"],
            form[role="search"] button[type="submit"],
            .search-bar button[type="submit"],
            form[method="GET"] button[type="submit"]:not(.btn-clear):not([class*="bg-slate"]):not([class*="bg-rose"]):not([class*="bg-gray"]):not([class*="text-slate"]),
            form[class*="filter"] button[type="submit"]:not(.btn-clear):not([class*="bg-slate"]):not([class*="bg-rose"]):not([class*="bg-gray"]):not([class*="text-slate"]),
            form.filter-bar button[type="submit"]:not(.btn-clear):not([class*="bg-slate"]):not([class*="bg-rose"]):not([class*="bg-gray"]):not([class*="text-slate"]),
            .filter-bar button[type="submit"]:not(.btn-clear):not([class*="bg-slate"]):not([class*="bg-rose"]):not([class*="bg-gray"]):not([class*="text-slate"]) {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                border: 1px solid ${hex} !important;
                color: #ffffff !important;
                box-shadow: none !important;
            }

            .btn-search *,
            .btn-filter *,
            .btn-adjust *,
            form[method="GET"] button[type="submit"]:not(.btn-clear):not([class*="bg-slate"]):not([class*="bg-rose"]):not([class*="bg-gray"]) * {
                color: #ffffff !important;
            }

            .btn-search:hover,
            button.btn-search:hover,
            .btn-filter:hover,
            button.btn-filter:hover,
            a.btn-filter:hover,
            .btn-adjust:hover,
            button.btn-adjust:hover,
            button[onclick*="search"]:hover,
            button[onclick*="Search"]:hover,
            button[onclick*="filter"]:hover,
            button[onclick*="Filter"]:hover,
            form[role="search"] button[type="submit"]:hover,
            form[method="GET"] button[type="submit"]:not(.btn-clear):hover,
            form[class*="filter"] button[type="submit"]:not(.btn-clear):hover,
            form.filter-bar button[type="submit"]:not(.btn-clear):hover,
            .filter-bar button[type="submit"]:not(.btn-clear):hover {
                background: ${hoverHex} !important;
                background-color: ${hoverHex} !important;
                background-image: none !important;
                border-color: ${hoverHex} !important;
                color: #ffffff !important;
            }

            /* 6. GENERAL FORM SUBMIT BUTTONS (Create/Edit records) */
            form button[type="submit"]:not(.btn-cancel):not(.btn-clear):not(.btn-submit):not([class*="bg-rose"]):not([class*="bg-red"]):not([class*="bg-slate"]):not([class*="bg-gray"]):not([class*="text-rose"]):not([class*="bg-transparent"]):not(.btn-secondary) {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                border-color: ${hex} !important;
                color: #ffffff !important;
            }
            form button[type="submit"]:not(.btn-cancel):not(.btn-clear):not(.btn-submit):not([class*="bg-rose"]):not([class*="bg-red"]):not([class*="bg-slate"]):not([class*="bg-gray"]):not([class*="text-rose"]):not([class*="bg-transparent"]):not(.btn-secondary):hover {
                background: ${hoverHex} !important;
                background-color: ${hoverHex} !important;
                background-image: none !important;
                border-color: ${hoverHex} !important;
            }

            /* 7. QUICK ACTION BUTTON */
            .crm-quick-action-btn,
            button.crm-quick-action-btn,
            button.bg-blue-50.text-blue-700,
            div[x-data*="open"] > button.bg-blue-50,
            div[x-data*="open"] > button.crm-quick-action-btn {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.12) !important;
                background-image: none !important;
                color: var(--link-color) !important;
                border: 1px solid rgba(${tr}, ${tg}, ${tb}, 0.3) !important;
            }
            .crm-quick-action-btn:hover,
            button.crm-quick-action-btn:hover,
            button.bg-blue-50.text-blue-700:hover,
            div[x-data*="open"] > button.crm-quick-action-btn:hover {
                background-color: ${hex} !important;
                background-image: none !important;
                color: #ffffff !important;
                border-color: ${hex} !important;
            }
            .crm-quick-action-btn svg,
            button.bg-blue-50.text-blue-700 svg {
                color: inherit !important;
            }

            /* 7b. CUSTOMER PORTAL DYNAMIC PILLS, ICON BOXES & BADGES */
            .crm-customer-pill,
            span.crm-customer-pill {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.12) !important;
                color: var(--link-color) !important;
                border: 1px solid rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
            }
            .crm-customer-icon-box,
            div.crm-customer-icon-box {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.12) !important;
                color: var(--link-color) !important;
                border: 1px solid rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
            }
            .crm-customer-badge,
            span.crm-customer-badge {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                color: #ffffff !important;
            }

            /* 8. ACTIVE TABS & VIEW PILLS */
            .filter-tab.active,
            html:not(.dark) .filter-tab.active,
            html.dark .filter-tab.active,
            .filter-tabs .filter-tab.active,
            .custom-view-pill.active,
            button[id^="view-tab-"].active,
            .nav-tab.active,
            .tab-active,
            .crm-tab-active,
            .crm-pill-active,
            button[role="tab"][aria-selected="true"] {
                background: ${hex} !important;
                background-color: ${hex} !important;
                background-image: none !important;
                border-color: ${hex} !important;
                color: #ffffff !important;
                box-shadow: none !important;
            }

            /* 9. TABLE VIEW DETAILS ACTION BUTTONS */
            .btn-view,
            a.btn-view,
            button.btn-view {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.1) !important;
                background-image: none !important;
                color: var(--link-color) !important;
                border: 1px solid rgba(${tr}, ${tg}, ${tb}, 0.25) !important;
            }
            .btn-view:hover,
            a.btn-view:hover,
            button.btn-view:hover {
                background-color: ${hex} !important;
                background-image: none !important;
                color: #ffffff !important;
                border-color: ${hex} !important;
            }

            /* 10. PAGINATION ACTIVE PAGE */
            nav[role="navigation"] span[aria-current="page"] > span,
            nav[role="navigation"] span[aria-current="page"] *,
            .pagination .active *,
            .pagination .page-item.active .page-link,
            span[aria-current="page"] > span {
                background: ${hex} !important;
                background-color: ${hex} !important;
                border-color: ${hex} !important;
                color: #ffffff !important;
            }

            /* 11. UNIVERSAL FORM ELEMENT BORDER & OUTLINE SYSTEM (ALL 27 FORM CONTROLS)
               Default: #2ba000 (crisp 2px solid outline with -1px offset, non-shifting)
               Changeable dynamically via window.setFormBorderColor(hex) */

            /* 1. Label */
            label.form-label,
            label.crm-label,
            .crm-input-group label,
            .form-group label,
            label.block.font-semibold,
            label.block.text-sm {
                transition: color 0.15s ease, border-color 0.15s ease;
            }
            label:has(input:focus),
            label:has(textarea:focus),
            label:has(select:focus),
            .crm-input-group:focus-within > label,
            .form-group:focus-within > label {
                color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }
            label.crm-option-label:focus-within,
            label.crm-option-label.is-active,
            label.crm-pill-label:has(input:checked) {
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: -1px !important;
            }

            /* 2. Text field / Text box */
            input[type="text"]:focus,
            input[type="text"]:focus-visible,
            input[type="text"]:active,
            input:not([type]):focus,
            input:not([type]):focus-visible,
            input.crm-input:focus,
            input.crm-input:focus-visible,
            .crm-input:focus,
            .crm-input:focus-visible,
            input.form-control:focus,
            input.form-input:focus,

            /* 3. Text area */
            textarea:focus,
            textarea:focus-visible,
            textarea:active,
            textarea.crm-textarea:focus,
            textarea.crm-textarea:focus-visible,
            .crm-textarea:focus,
            .crm-textarea:focus-visible,

            /* 4. Search field / Search bar */
            input[type="search"]:focus,
            input[type="search"]:focus-visible,
            input[type="search"]:active,
            input[placeholder*="Search" i]:focus,
            input[placeholder*="Search" i]:focus-visible,
            input[placeholder*="search" i]:focus,
            input[placeholder*="search" i]:focus-visible,
            input[name*="search" i]:focus,
            input[id*="search" i]:focus,
            .crm-search-input:focus,
            .crm-search-input:focus-visible,
            .ld-search-input:focus,
            .crm-combobox-search-input:focus,
            .crm-combobox-search-input:focus-visible,

            /* 5. Email field */
            input[type="email"]:focus,
            input[type="email"]:focus-visible,
            input[type="email"]:active,

            /* 6. Password field */
            input[type="password"]:focus,
            input[type="password"]:focus-visible,
            input[type="password"]:active,

            /* 7. Number field */
            input[type="number"]:focus,
            input[type="number"]:focus-visible,
            input[type="number"]:active,

            /* 8. Phone field */
            input[type="tel"]:focus,
            input[type="tel"]:focus-visible,
            input[type="tel"]:active,
            input[name*="phone" i]:focus,
            input[name*="mobile" i]:focus,

            /* 9. Dropdown / Select */
            select:focus,
            select:active,
            select:focus-visible,
            select.crm-select:focus,
            select.crm-select:active,
            select.crm-select:focus-visible,
            .crm-select:focus,
            .crm-select:active,
            .crm-select:focus-visible,

            /* 10. Searchable dropdown & 21. Dropdown trigger */
            .crm-combobox-trigger:focus,
            .crm-combobox-trigger:focus-visible,
            .crm-combobox-trigger:active,
            .crm-combobox-trigger[aria-expanded="true"],
            .crm-searchable-combobox.is-open .crm-combobox-trigger,
            [data-combobox].is-open .crm-combobox-trigger,
            .crm-combobox-wrapper:focus-within .crm-combobox-trigger,

            /* 13. Date picker */
            input[type="date"]:focus,
            input[type="date"]:focus-visible,
            input[type="date"]:active,
            input[type="datetime-local"]:focus,
            input[type="datetime-local"]:focus-visible,
            .crm-datepicker:focus,
            .crm-datepicker:active,

            /* 14. Time picker */
            input[type="time"]:focus,
            input[type="time"]:focus-visible,
            input[type="time"]:active {
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: -1px !important;
                box-shadow: none !important;
                -webkit-box-shadow: none !important;
                --tw-ring-color: transparent !important;
                --tw-ring-shadow: 0 0 #0000 !important;
                --tw-ring-offset-shadow: 0 0 #0000 !important;
                --tw-shadow: 0 0 #0000 !important;
            }

            /* 11. Checkbox */
            input[type="checkbox"]:focus,
            input[type="checkbox"]:focus-visible,
            .crm-checkbox:focus {
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 1px !important;
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }
            input[type="checkbox"]:checked,
            .crm-checkbox:checked {
                accent-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }

            /* 12. Radio button */
            input[type="radio"]:focus,
            input[type="radio"]:focus-visible,
            .crm-radio:focus {
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 1px !important;
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }
            input[type="radio"]:checked,
            .crm-radio:checked {
                accent-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }

            /* 15. File upload */
            input[type="file"]:focus,
            input[type="file"]:focus-visible,
            .crm-file-upload:focus-within,
            .crm-file-dropzone:focus-within,
            .crm-file-dropzone.dragover {
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: -1px !important;
            }
            input[type="file"]::file-selector-button {
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                transition: all 0.15s ease;
            }
            input[type="file"]::file-selector-button:hover {
                outline: 1px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }

            /* 16. Slider / Range input */
            input[type="range"]:focus,
            input[type="range"]:focus-visible,
            .crm-range:focus {
                accent-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 2px !important;
            }

            /* 17. Button */
            button:focus-visible:not(.btn-no-outline),
            .crm-btn:focus-visible,
            .btn:focus-visible,
            button.crm-btn-secondary:focus-visible {
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 1px !important;
            }

            /* 18. Submit button */
            button[type="submit"]:focus-visible,
            input[type="submit"]:focus-visible,
            .crm-btn-primary:focus-visible {
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 1px !important;
            }

            /* 19. Reset button */
            button[type="reset"]:focus-visible,
            input[type="reset"]:focus-visible {
                outline: 2px solid var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                outline-offset: 1px !important;
            }

            /* 20. Placeholder text */
            html:not(.dark) input::placeholder,
            html:not(.dark) textarea::placeholder,
            html:not(.dark) .crm-combobox-search-input::placeholder,
            html:not(.dark) .crm-combobox-placeholder {
                color: #6B7280 !important;
                font-weight: 400 !important;
                opacity: 1 !important;
            }
            html.dark input::placeholder,
            html.dark textarea::placeholder,
            html.dark .crm-combobox-search-input::placeholder,
            html.dark .crm-combobox-placeholder {
                color: #94A3B8 !important;
                font-weight: 400 !important;
                opacity: 1 !important;
            }

            /* 22. Dropdown panel */
            .crm-combobox-dropdown,
            .crm-combobox-menu,
            [data-combobox-dropdown],
            .crm-combobox-panel {
                border-color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }

            /* 23. Option / List item (Comboboxes & Native Select Dropdowns — Soft Light Theme Highlight) */
            .crm-combobox-item:hover,
            .crm-combobox-item.is-highlighted,
            .crm-combobox-item.is-selected,
            .crm-combobox-option:hover,
            [role="option"]:hover,
            [role="option"][aria-selected="true"] {
                background-color: var(--crm-dropdown-highlight-bg, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 14%, #ffffff)) !important;
                color: #111827 !important;
            }
            html.dark .crm-combobox-item:hover,
            html.dark .crm-combobox-item.is-highlighted,
            html.dark .crm-combobox-item.is-selected,
            html.dark .crm-combobox-option:hover,
            html.dark [role="option"]:hover,
            html.dark [role="option"][aria-selected="true"] {
                background-color: var(--crm-dropdown-highlight-bg-dark, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 26%, #0f172a)) !important;
                color: #F8FAFC !important;
            }
            select {
                accent-color: var(--crm-form-border-color, #2563EB) !important;
            }
            select option:hover,
            select option:focus,
            select option:checked {
                background-color: var(--crm-dropdown-highlight-bg, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 14%, #ffffff)) !important;
                background: linear-gradient(0deg, var(--crm-dropdown-highlight-bg, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 14%, #ffffff)) 0%, var(--crm-dropdown-highlight-bg, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 14%, #ffffff)) 100%) !important;
                color: #111827 !important;
            }
            html.dark select option:hover,
            html.dark select option:focus,
            html.dark select option:checked {
                background-color: var(--crm-dropdown-highlight-bg-dark, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 26%, #0f172a)) !important;
                background: linear-gradient(0deg, var(--crm-dropdown-highlight-bg-dark, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 26%, #0f172a)) 0%, var(--crm-dropdown-highlight-bg-dark, color-mix(in srgb, var(--crm-form-border-color, #2563EB) 26%, #0f172a)) 100%) !important;
                color: #F8FAFC !important;
            }

            /* 23b. Date & Time Input Segment Focus Highlights (Individual rules so browsers never drop the block) */
            input[type="date"],
            input[type="datetime-local"],
            input[type="time"],
            input[type="month"],
            input[type="week"] {
                accent-color: ${hex} !important;
            }
            input::-webkit-datetime-edit-day-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            input::-webkit-datetime-edit-month-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            input::-webkit-datetime-edit-year-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            input::-webkit-datetime-edit-hour-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            input::-webkit-datetime-edit-minute-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            input::-webkit-datetime-edit-ampm-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.16) !important;
                color: ${linkLight} !important;
                -webkit-text-fill-color: ${linkLight} !important;
                border-radius: 3px !important;
                outline: none !important;
            }
            html.dark input::-webkit-datetime-edit-day-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }
            html.dark input::-webkit-datetime-edit-month-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }
            html.dark input::-webkit-datetime-edit-year-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }
            html.dark input::-webkit-datetime-edit-hour-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }
            html.dark input::-webkit-datetime-edit-minute-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }
            html.dark input::-webkit-datetime-edit-ampm-field:focus {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.28) !important;
                color: ${linkDark} !important;
                -webkit-text-fill-color: ${linkDark} !important;
            }

            /* 23c. Sidebar Active & Hover Navigation Items (Light-tinted Theme Accent) */
            aside nav a:hover {
                background-color: var(--crm-accent-soft, rgba(${tr}, ${tg}, ${tb}, 0.12)) !important;
                color: var(--link-color, ${hex}) !important;
            }
            aside nav a:hover svg {
                color: ${hex} !important;
            }
            aside nav a.crm-active-link,
            aside nav a.crm-active-link:hover {
                background-color: var(--crm-accent-soft, rgba(${tr}, ${tg}, ${tb}, 0.14)) !important;
                color: var(--link-color, ${hex}) !important;
                font-weight: 700 !important;
            }
            aside nav a.crm-active-link svg {
                color: ${hex} !important;
            }
            html.dark aside nav a,
            html.dark aside nav a span,
            html.dark aside nav a svg,
            html.dark aside nav button,
            html.dark aside nav button span,
            html.dark aside nav button svg {
                color: #ffffff !important;
            }
            html.dark aside nav a:hover,
            html.dark aside nav button:hover {
                background-color: rgba(255, 255, 255, 0.08) !important;
                color: #ffffff !important;
            }
            html.dark aside nav a.crm-active-link,
            html.dark aside nav a.crm-active-link:hover,
            html.dark aside nav button.crm-active-link,
            html.dark aside nav button.crm-active-link:hover {
                background: ${(['#2563eb', '#1e1b4b', '#4f46e5', '#262160'].includes(hex.toLowerCase())) ? '#262160' : `color-mix(in srgb, ${hex} 58%, #0f172a)`} !important;
                background-color: ${(['#2563eb', '#1e1b4b', '#4f46e5', '#262160'].includes(hex.toLowerCase())) ? '#262160' : `color-mix(in srgb, ${hex} 58%, #0f172a)`} !important;
                color: #ffffff !important;
            }
            html.dark aside nav a.crm-active-link svg,
            html.dark aside nav button.crm-active-link svg {
                color: #ffffff !important;
            }

            /* 24. Results count */
            .crm-combobox-count,
            .crm-combobox-results-count,
            .crm-results-count {
                color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                border-color: rgba(var(--crm-form-border-rgb, 43, 160, 0), 0.3) !important;
            }

            /* 25. Selected-state indicator */
            .crm-combobox-item.is-selected svg,
            .is-selected-indicator,
            [aria-selected="true"] .crm-combobox-check {
                color: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
                stroke: var(--crm-form-border-color, var(--crm-accent, #2563eb)) !important;
            }

            /* 26. Secondary text / Description */
            .crm-combobox-item-desc,
            .form-text,
            .form-description,
            .crm-secondary-text {
                opacity: 0.85;
            }

            .crm-combobox-trigger,
            .crm-combobox-trigger:hover,
            .crm-combobox-trigger:focus,
            .crm-combobox-trigger:focus-visible,
            .crm-combobox-trigger:active,
            .crm-combobox-trigger[aria-expanded="true"],
            .crm-searchable-combobox.is-open .crm-combobox-trigger,
            select:active,
            select.crm-select:active,
            .crm-select:active {
                background-color: var(--card-bg, #ffffff) !important;
                background: var(--card-bg, #ffffff) !important;
                background-image: none !important;
                transform: none !important;
            }
            html.dark .crm-combobox-trigger,
            html.dark .crm-combobox-trigger:hover,
            html.dark .crm-combobox-trigger:focus,
            html.dark .crm-combobox-trigger:focus-visible,
            html.dark .crm-combobox-trigger:active,
            html.dark .crm-combobox-trigger[aria-expanded="true"],
            html.dark .crm-searchable-combobox.is-open .crm-combobox-trigger,
            html.dark select:active,
            html.dark select.crm-select:active,
            html.dark .crm-select:active {
                background-color: #0f172a !important;
                background: #0f172a !important;
                background-image: none !important;
                transform: none !important;
            }

            /* 12. TEXT ACCENTS, LABELS & ALL MODULE CONTENT LINKS */
            .text-blue-600:not(.btn-primary):not([class*="bg-blue"]):not([class*="bg-[#2563eb]"]):not(.btn-search):not(.btn-filter):not(.text-white),
            .text-blue-500:not(.btn-primary):not([class*="bg-blue"]):not([class*="bg-[#2563eb]"]):not(.btn-search):not(.btn-filter):not(.text-white),
            .text-blue-700:not(.btn-primary):not([class*="bg-blue"]):not([class*="bg-[#2563eb]"]):not(.btn-search):not(.btn-filter):not(.text-white),
            .text-blue-800:not(.btn-primary):not([class*="bg-blue"]):not(.text-white),
            .text-indigo-600:not(.btn-primary):not([class*="bg-indigo"]):not(.text-white),
            .text-indigo-700:not(.btn-primary):not([class*="bg-indigo"]):not(.text-white),
            .text-indigo-800:not(.btn-primary):not([class*="bg-indigo"]):not(.text-white),
            .text-sky-600:not(.btn-primary):not([class*="bg-sky"]):not(.text-white),
            .text-sky-700:not(.btn-primary):not([class*="bg-sky"]):not(.text-white),
            .text-purple-600:not(.btn-primary):not([class*="bg-purple"]):not(.text-white),
            .text-purple-700:not(.btn-primary):not([class*="bg-purple"]):not(.text-white),
            .text-purple-800:not(.btn-primary):not([class*="bg-purple"]):not(.text-white),
            html.dark .dark\:text-blue-400:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-blue-300:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-indigo-400:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-indigo-300:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-sky-400:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-sky-300:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-purple-400:not(.btn-primary):not(.text-white),
            html.dark .dark\:text-purple-300:not(.btn-primary):not(.text-white),
            .cell-name a,
            .cell-no a,
            .leads-table .cell-name a,
            .ld-root .ld-scroll table.ld-table td a.ld-name,
            a.ld-name,
            table td a:not(.btn):not([class*="btn"]):not([class*="text-emerald"]):not([class*="text-green"]):not([class*="text-amber"]):not([class*="text-yellow"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-slate"]):not([class*="text-gray"]):not(.text-white),
            a:not(.btn):not(.btn-primary):not(.btn-secondary):not(.btn-subtle):not(.btn-inline-add):not([class*="btn-"]):not(aside a):not(.crm-brand-logo):not(.text-white):not([class*="text-white"]):not(.crm-filter-tab):not(.filter-tab):not(.active):not([class*="active"]):not(.filter-tabs a):not(.section-nav-link):not([class*="text-emerald"]):not([class*="text-amber"]):not([class*="text-rose"]):not([class*="text-red"]):not([class*="text-slate"]):not([class*="text-gray"]:not([class*="underline"])),
            td[x-show*="map"] a,
            a[href*="projects/"]:not(.btn):not([class*="text-emerald"]):not([class*="text-rose"]),
            a[href*="workers/"]:not(.btn),
            a[href*="suppliers/"]:not(.btn),
            a[href*="leads/"]:not(.btn),
            a[href*="quotations/"]:not(.btn) {
                color: var(--link-color) !important;
            }
            .cell-name a:hover,
            .cell-no a:hover,
            .leads-table .cell-name a:hover,
            .ld-root .ld-scroll table.ld-table td a.ld-name:hover,
            a.ld-name:hover,
            table td a:hover,
            td[x-show*="map"] a:hover {
                color: var(--link-hover) !important;
            }

            /* 13. ACCENT BADGES, STATUS PILLS, DOTS & TIMELINE */
            span.rounded-full.bg-blue-600,
            span.rounded-full.bg-blue-500,
            span.rounded-full.bg-sky-500,
            span.rounded-full.bg-indigo-600,
            span.rounded-full.bg-indigo-500,
            span.w-3.h-3.rounded-full.bg-blue-600,
            span.w-2\.5.h-2\.5.rounded-full.bg-blue-500,
            span.w-2\.5.h-2\.5.rounded-full.bg-blue-600 {
                background-color: ${hex} !important;
            }

            .bg-blue-50:not(.btn-primary):not(.btn),
            .bg-blue-100:not(.btn-primary):not(.btn),
            .bg-indigo-50:not(.btn-primary):not(.btn),
            .bg-indigo-100:not(.btn-primary):not(.btn),
            .bg-purple-50:not(.btn-primary):not(.btn),
            .bg-purple-100:not(.btn-primary):not(.btn),
            .bg-sky-50:not(.btn-primary):not(.btn),
            .bg-sky-100:not(.btn-primary):not(.btn),
            html.dark .dark\:bg-blue-950\/60,
            html.dark .dark\:bg-blue-950\/70,
            html.dark .dark\:bg-blue-950\/30,
            html.dark .dark\:bg-indigo-900\/30,
            html.dark .dark\:bg-indigo-950\/30,
            html.dark .dark\:bg-indigo-950,
            html.dark .dark\:bg-purple-950\/30,
            html.dark .dark\:bg-purple-950\/40,
            html.dark .dark\:bg-sky-950\/40 {
                background-color: rgba(${tr}, ${tg}, ${tb}, 0.12) !important;
            }

            .border-blue-100,
            .border-blue-200,
            .border-blue-300,
            .border-indigo-100,
            .border-indigo-200,
            .border-purple-100,
            .border-purple-200,
            .border-sky-100,
            .border-sky-200,
            html.dark .dark\:border-blue-800,
            html.dark .dark\:border-blue-900\/40,
            html.dark .dark\:border-indigo-800,
            html.dark .dark\:border-purple-800,
            html.dark .dark\:border-sky-800 {
                border-color: rgba(${tr}, ${tg}, ${tb}, 0.3) !important;
            }

            .border-l-2.border-blue-500,
            .border-l-2.border-blue-600,
            .border-l-2.border-indigo-500,
            .border-b-2.border-blue-600,
            .border-b-2.border-indigo-600 {
                border-color: ${hex} !important;
            }

            /* Calendar & Dispatch pill tabs */
            .crm-plain-tab.active,
            html.dark .crm-plain-tab.active {
                background-color: var(--crm-accent-soft) !important;
                border-color: ${hex} !important;
                color: var(--link-color) !important;
            }

            /* Active Timeframe & Tab Pills */
            .crm-tab-active,
            .crm-tab-active *:not(svg):not(svg *),
            .crm-pill-active,
            .crm-pill-active *:not(svg):not(svg *),
            a.crm-tab-active,
            a.crm-tab-active *:not(svg):not(svg *),
            a.crm-pill-active,
            a.crm-pill-active *:not(svg):not(svg *) {
                background-color: ${hex} !important;
                color: #ffffff !important;
            }
            .crm-tab-active svg,
            .crm-tab-active svg *,
            .crm-pill-active svg,
            .crm-pill-active svg * {
                background-color: transparent !important;
                color: #ffffff !important;
                stroke: #ffffff !important;
            }

            /* Search icon dimensional guard */
            .relative.flex.items-center > svg.pointer-events-none {
                width: 16px !important;
                height: 16px !important;
                min-width: 16px !important;
                max-width: 16px !important;
                min-height: 16px !important;
                max-height: 16px !important;
            }
        `;

        // Automatically recolor all logo images on the page
        if (typeof window.recolorCrmBrandLogo === 'function') {
            window.recolorCrmBrandLogo(hex);
        }

        // Charts draw their main series with window.crmAccentColor(); swap the old theme colour
        // for the new one and leave the other series (green, amber, grey...) as they are
        const previous = window.crmChartAccent;
        window.crmChartAccent = hex;
        try {
            if (previous && previous.toLowerCase() !== hex.toLowerCase() && window.Chart && window.Chart.instances) {
                const swap = function(value) {
                    if (Array.isArray(value)) return value.map(swap);
                    return (typeof value === 'string' && value.toLowerCase() === previous.toLowerCase()) ? hex : value;
                };
                Object.values(window.Chart.instances).forEach(function(chart) {
                    if (!chart || !chart.data || !chart.data.datasets) return;
                    chart.data.datasets.forEach(function(ds) {
                        ['backgroundColor', 'borderColor', 'hoverBackgroundColor', 'pointBackgroundColor', 'pointBorderColor'].forEach(function(key) {
                            if (ds[key] !== undefined) ds[key] = swap(ds[key]);
                        });
                    });
                    chart.update('none');
                });
            }
        } catch(e) {}
    };

    // The current theme colour as a plain hex, for charts and other canvas drawing
    window.crmAccentColor = function() {
        return window.crmChartAccent
            || getComputedStyle(document.documentElement).getPropertyValue('--crm-accent').trim()
            || '#2563eb';
    };

    // Cross-page mode lookup: checks user-scoped key, generic key, legacy 'theme' key, and cookie
    function getCrmCookie(name) {
        try {
            const v = document.cookie.match('(^|;) ?' + name + '=([^;]*)(;|$)');
            return v ? decodeURIComponent(v[2]) : null;
        } catch(e) { return null; }
    }
    const cookieMode = getCrmCookie('crm_mode');

    // Immediate execution on <head> parse (prevents FOUC)
    let storedMode = null;
    let storedStyle = null;
    let initialAccent = null;
    try {
        storedMode = localStorage.getItem(modeKey) || 
                     localStorage.getItem('crm_mode') || 
                     localStorage.getItem('theme') || 
                     cookieMode;
        storedStyle = localStorage.getItem(styleKey) || localStorage.getItem('crm_theme_style');
        initialAccent = localStorage.getItem(accentKey) || localStorage.getItem('crm_accent');
    } catch(e) {}

    let activeMode = storedMode || dbMode || 'night';
    if (activeMode === 'light') activeMode = 'day';
    if (activeMode === 'dark') activeMode = 'night';

    let isDark = (activeMode === 'night');
    if (activeMode === 'auto') {
        isDark = Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    }

    function syncMobileStatusBarColor(isDarkMode) {
        const color = isDarkMode ? '#0f172a' : '#ffffff';
        const barStyle = isDarkMode ? 'black-translucent' : 'default';
        const themeMeta = document.querySelector('meta[name="theme-color"]');
        if (themeMeta) themeMeta.setAttribute('content', color);
        const appleMeta = document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]');
        if (appleMeta) appleMeta.setAttribute('content', barStyle);
    }

    if (isDark) {
        document.documentElement.classList.add('dark'); document.documentElement.setAttribute('data-theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark'); document.documentElement.setAttribute('data-theme', 'light');
    }
    syncMobileStatusBarColor(isDark);

    // Definitive Universal CRM Mode Switcher & Synchronizer
    window.applyCrmMode = function(mode, persistBackend) {
        if (persistBackend === undefined) persistBackend = true;
        let target = mode;
        if (target === 'light') target = 'day';
        if (target === 'dark') target = 'night';

        const isNight = (target === 'night') || 
                        (target === 'auto' && Boolean(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches));

        if (isNight) {
            document.documentElement.classList.add('dark'); document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.documentElement.classList.remove('dark'); document.documentElement.setAttribute('data-theme', 'light');
        }
        syncMobileStatusBarColor(isNight);

        const standardMode = isNight ? 'night' : 'day';

        // Write to ALL keys for absolute consistency across any script/page
        try {
            localStorage.setItem('crm_mode', standardMode);
            localStorage.setItem('theme', isNight ? 'dark' : 'light');
            if (modeKey) localStorage.setItem(modeKey, standardMode);
            if (currentUserId) localStorage.setItem('crm_mode_user_' + currentUserId, standardMode);
            const expDate = new Date(Date.now() + 365*24*60*60*1000).toUTCString();
            document.cookie = "crm_mode=" + standardMode + "; path=/; expires=" + expDate + "; max-age=31536000; SameSite=Lax";
            document.cookie = "crm_mode=" + standardMode + "; path=/; expires=" + expDate;
        } catch(e) {}

        // Fire both custom events so all components (header, body, modals) update instantly
        window.dispatchEvent(new CustomEvent('theme-mode-changed', { detail: { mode: standardMode, isDark: isNight } }));
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { userId: currentUserId, mode: standardMode, isDark: isNight } }));

        // Persist to backend database and session with keepalive so page navigation cannot abort it
        if (persistBackend) {
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (token) {
                try {
                    fetch('/profile/theme', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ mode: standardMode }),
                        keepalive: true
                    }).catch(function() {});
                } catch(e) {}
            }
        }

        return isNight;
    };

    window.crmToggleTheme = function() {
        const isCurrentlyDark = document.documentElement.classList.contains('dark');
        return window.applyCrmMode(isCurrentlyDark ? 'day' : 'night', true);
    };

    const themeStyle = storedStyle || dbStyle || 'lite';
    document.documentElement.setAttribute('data-header-theme', themeStyle);

    const activeAccent = initialAccent || dbAccent || '#2563eb';
    window.applyGlobalCrmAccent(activeAccent);

    // Re-apply once DOM is ready so late-rendered elements get recolored logo
    document.addEventListener('DOMContentLoaded', function() {
        let accent = null;
        try { accent = localStorage.getItem(accentKey); } catch(e) {}
        if (!accent) accent = dbAccent || '#2563eb';
        window.applyGlobalCrmAccent(accent);
        window.recolorCrmBrandLogo(accent);
        const styleEl = document.getElementById('crm-dynamic-theme-overrides');
        if (styleEl && document.body && (styleEl.parentNode !== document.body || styleEl.nextSibling !== null)) {
            document.body.appendChild(styleEl);
        }
    });

    // Cross-tab and custom event synchronization - strictly scoped to this user
    window.addEventListener('theme-changed', function(e) {
        if (e.detail && (!e.detail.userId || e.detail.userId == currentUserId)) {
            if (e.detail.accent) {
                window.applyGlobalCrmAccent(e.detail.accent);
                window.recolorCrmBrandLogo(e.detail.accent);
            }
        }
    });

    window.addEventListener('storage', function(e) {
        if (e.key === accentKey && e.newValue) {
            window.applyGlobalCrmAccent(e.newValue);
            window.recolorCrmBrandLogo(e.newValue);
        }
        if ((e.key === modeKey || e.key === 'crm_mode' || e.key === 'theme') && e.newValue) {
            window.applyCrmMode(e.newValue, false);
        }
    });
})();
</script>
