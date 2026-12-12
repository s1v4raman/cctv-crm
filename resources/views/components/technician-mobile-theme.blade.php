{{-- Design 5 (Modular Shift-Card & Metric Pills) — Strictly scoped to Technician Mobile App (< 1024px) --}}
<style>
@media (max-width: 1023px) {
    html:not(.dark):has(body.tech-mobile-app),
    html:not(.dark) body.tech-mobile-app,
    html:not(.dark) body.tech-mobile-app .tech-mobile-scope {
        --tech-bg: #F3F5F8;
        --tech-surface: #FFFFFF;
        --tech-surface-alt: #FFFFFF;
        --tech-surface-elevated: #F8FAFC;
        --tech-border: #E2E8F0;
        --tech-card-border: rgba(15, 23, 42, 0.06);
        --tech-text: #0F172A;
        --tech-muted: #64748B;
        --tech-cyan: #0891B2;
        --tech-cyan-bg: rgba(8, 145, 178, 0.10);
        --tech-cyan-border: rgba(8, 145, 178, 0.25);
        --tech-amber: #EA580C;
        --tech-amber-bg: rgba(234, 88, 12, 0.10);
        --tech-amber-border: rgba(234, 88, 12, 0.25);
        --tech-emerald: #16A34A;
        --tech-emerald-bg: rgba(22, 163, 74, 0.10);
        --tech-emerald-border: rgba(22, 163, 74, 0.25);
        --tech-slate: #64748B;
        --page-bg: #F3F5F8;
        --card-bg: #FFFFFF;
        --card-border: #E2E8F0;
        --text-main: #0F172A;
        --text-muted: #64748B;
        --crm-accent: #06B6D4;
        --crm-accent-hover: #0891B2;
        --crm-accent-rgb: 6, 182, 212;
        --crm-form-border-color: #06B6D4;
        --crm-form-border-rgb: 6, 182, 212;
    }

    html.dark:has(body.tech-mobile-app),
    html.dark body.tech-mobile-app,
    html.dark body.tech-mobile-app .tech-mobile-scope {
        --tech-bg: #0D1015;
        --tech-surface: #1D2228;
        --tech-surface-alt: #1D2228;
        --tech-topbar: #13161D;
        --tech-surface-elevated: #242933;
        --tech-border: #2A303B;
        --tech-card-border: rgba(255, 255, 255, 0.05);
        --tech-text: #F1F5F9;
        --tech-muted: #94A3B8;
        --tech-cyan: #06B6D4;
        --tech-cyan-bg: rgba(6, 182, 212, 0.14);
        --tech-cyan-border: rgba(6, 182, 212, 0.35);
        --tech-amber: #FB923C;
        --tech-amber-bg: rgba(251, 146, 60, 0.14);
        --tech-amber-border: rgba(251, 146, 60, 0.35);
        --tech-emerald: #22C55E;
        --tech-emerald-bg: rgba(34, 197, 94, 0.14);
        --tech-emerald-border: rgba(34, 197, 94, 0.35);
        --tech-slate: #94A3B8;
        --page-bg: #0D1015;
        --card-bg: #1D2228;
        --card-border: #2A303B;
        --text-main: #F1F5F9;
        --text-muted: #94A3B8;
        --crm-accent: #06B6D4;
        --crm-accent-hover: #0891B2;
        --crm-accent-rgb: 6, 182, 212;
        --crm-form-border-color: #06B6D4;
        --crm-form-border-rgb: 6, 182, 212;
    }

    /* Lock Technician Mobile App to Single Standard #06B6D4 Accent & Hide Color Theme Customizer */
    html:not(.dark) body.tech-mobile-app {
        --crm-accent: #06B6D4 !important;
        --crm-accent-hover: #0891B2 !important;
        --crm-accent-rgb: 6, 182, 212 !important;
        --crm-accent-soft: rgba(6, 182, 212, 0.14) !important;
        --link-color: #0891B2 !important;
        --crm-form-border-color: #06B6D4 !important;
        --crm-form-border-rgb: 6, 182, 212 !important;
    }

    html.dark body.tech-mobile-app {
        --crm-accent: #06B6D4 !important;
        --crm-accent-hover: #0891B2 !important;
        --crm-accent-rgb: 6, 182, 212 !important;
        --crm-accent-soft: rgba(6, 182, 212, 0.18) !important;
        --link-color: #06B6D4 !important;
        --crm-form-border-color: #06B6D4 !important;
        --crm-form-border-rgb: 6, 182, 212 !important;
    }

    body.tech-mobile-app .crm-theme-preferences-card,
    body.tech-mobile-app .tech-hide-mobile-field-btn,
    body.tech-mobile-app #projectWizardForm .hidden {
        display: none !important;
    }

    html:has(body.tech-mobile-app),
    body.tech-mobile-app,
    body.tech-mobile-app #main-content,
    body.tech-mobile-app #main-content .crm-content,
    body.tech-mobile-app #main-content .tech-mobile-scope,
    html.dark body.tech-mobile-app #main-content .tech-mobile-scope,
    html:not(.dark) body.tech-mobile-app #main-content .tech-mobile-scope,
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-950,
    html:not(.dark) body.tech-mobile-app #main-content .bg-\[\#F8FAFC\] {
        background-color: var(--tech-bg) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #main-content {
        padding-bottom: 6rem !important;
    }

    html.dark body.tech-mobile-app #main-content {
        background: #0D1015 !important;
        background-color: #0D1015 !important;
    }

    html.dark body.tech-mobile-app #main-content .crm-content,
    html.dark body.tech-mobile-app #main-content .tech-mobile-scope {
        background: transparent !important;
    }

    html:has(body.tech-mobile-app),
    body.tech-mobile-app,
    body.tech-mobile-app > div,
    body.tech-mobile-app main,
    body.tech-mobile-app .tech-mobile-scope,
    body.tech-mobile-app #main-content > div,
    body.tech-mobile-app #main-content .min-h-screen,
    html.dark body.tech-mobile-app .bg-slate-950,
    html.dark body.tech-mobile-app .dark\:bg-slate-950,
    html.dark body.tech-mobile-app .bg-gray-950,
    html.dark body.tech-mobile-app .dark\:bg-gray-950,
    html.dark body.tech-mobile-app .bg-\[\#0b1120\],
    html.dark body.tech-mobile-app .dark\:bg-\[\#0b1120\],
    html.dark body.tech-mobile-app .bg-\[\#0f172a\],
    html.dark body.tech-mobile-app .dark\:bg-\[\#0f172a\] {
        background-color: var(--tech-bg) !important;
        color: var(--tech-text) !important;
    }

    /* Design 5 Scrollbar & Up/Down Scroll Buttons across ALL Technician Mobile Modules */
    html:has(body.tech-mobile-app),
    body.tech-mobile-app,
    body.tech-mobile-app * {
        scrollbar-width: thin;
        scrollbar-color: var(--tech-border) var(--tech-bg);
    }

    html:has(body.tech-mobile-app)::-webkit-scrollbar,
    body.tech-mobile-app::-webkit-scrollbar,
    body.tech-mobile-app *::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    html:has(body.tech-mobile-app)::-webkit-scrollbar-track,
    body.tech-mobile-app::-webkit-scrollbar-track,
    body.tech-mobile-app *::-webkit-scrollbar-track,
    html:has(body.tech-mobile-app)::-webkit-scrollbar-corner,
    body.tech-mobile-app::-webkit-scrollbar-corner,
    body.tech-mobile-app *::-webkit-scrollbar-corner {
        background: var(--tech-bg) !important;
    }

    html:has(body.tech-mobile-app)::-webkit-scrollbar-thumb,
    body.tech-mobile-app::-webkit-scrollbar-thumb,
    body.tech-mobile-app *::-webkit-scrollbar-thumb {
        background-color: var(--tech-border) !important;
        border-radius: 9999px;
        border: 2px solid var(--tech-bg);
    }

    html:has(body.tech-mobile-app)::-webkit-scrollbar-thumb:hover,
    body.tech-mobile-app::-webkit-scrollbar-thumb:hover,
    body.tech-mobile-app *::-webkit-scrollbar-thumb:hover {
        background-color: var(--tech-cyan) !important;
    }

    html:has(body.tech-mobile-app)::-webkit-scrollbar-button:single-button,
    body.tech-mobile-app::-webkit-scrollbar-button:single-button,
    body.tech-mobile-app *::-webkit-scrollbar-button:single-button {
        background-color: var(--tech-surface) !important;
        display: block;
        height: 14px;
        width: 8px;
        background-repeat: no-repeat;
        background-position: center;
        background-size: 8px 8px;
    }

    html.dark:has(body.tech-mobile-app)::-webkit-scrollbar-button:single-button:vertical:decrement,
    html.dark body.tech-mobile-app *::-webkit-scrollbar-button:single-button:vertical:decrement {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath fill='%2306B6D4' d='M6 3L1 8h10z'/%3E%3C/svg%3E");
    }

    html.dark:has(body.tech-mobile-app)::-webkit-scrollbar-button:single-button:vertical:increment,
    html.dark body.tech-mobile-app *::-webkit-scrollbar-button:single-button:vertical:increment {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath fill='%2306B6D4' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    }

    html:not(.dark):has(body.tech-mobile-app)::-webkit-scrollbar-button:single-button:vertical:decrement,
    html:not(.dark) body.tech-mobile-app *::-webkit-scrollbar-button:single-button:vertical:decrement {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath fill='%230891B2' d='M6 3L1 8h10z'/%3E%3C/svg%3E");
    }

    html:not(.dark):has(body.tech-mobile-app)::-webkit-scrollbar-button:single-button:vertical:increment,
    html:not(.dark) body.tech-mobile-app *::-webkit-scrollbar-button:single-button:vertical:increment {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath fill='%230891B2' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    }

    /* Topbar & Slide-out Drawer */
    body.tech-mobile-app .crm-topbar {
        background-color: var(--tech-topbar, var(--tech-surface-alt)) !important;
        border-bottom: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
        padding-left: 1rem !important;
        padding-right: 1rem !important;
    }

    body.tech-mobile-app .crm-topbar .crm-page-title {
        color: var(--tech-text) !important;
        font-weight: 700 !important;
        letter-spacing: -0.01em;
    }

    body.tech-mobile-app .crm-topbar #header-theme-toggle-btn,
    body.tech-mobile-app .crm-topbar #header-notification-btn,
    body.tech-mobile-app .crm-topbar .btn-icon,
    html.dark body.tech-mobile-app .crm-topbar #header-theme-toggle-btn,
    html.dark body.tech-mobile-app .crm-topbar #header-notification-btn,
    html.dark body.tech-mobile-app .crm-topbar .btn-icon {
        background-color: var(--tech-surface) !important;
        border: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
        border-radius: 0.75rem !important;
    }

    body.tech-mobile-app .crm-topbar button[aria-label*="Search"],
    body.tech-mobile-app .crm-topbar button[title="Search"] {
        color: var(--tech-muted) !important;
    }

    /* Topbar Popovers (Notifications #crm-notif-panel & User Menu #crm-user-panel) on Technician Mobile */
    body.tech-mobile-app #crm-notif-panel,
    body.tech-mobile-app #crm-notif-panel > div,
    body.tech-mobile-app #crm-user-panel,
    body.tech-mobile-app #crm-user-panel > div,
    html:not(.dark) body.tech-mobile-app #crm-user-panel .bg-slate-50\/80,
    html:not(.dark) body.tech-mobile-app #crm-user-panel .bg-slate-50\/40,
    html.dark body.tech-mobile-app #crm-notif-panel,
    html.dark body.tech-mobile-app #crm-notif-panel .dark\:bg-slate-900\/80,
    html.dark body.tech-mobile-app #crm-notif-panel .dark\:bg-slate-900\/60,
    html.dark body.tech-mobile-app #crm-notif-panel .dark\:bg-slate-900\/50,
    html.dark body.tech-mobile-app #crm-notif-panel .dark\:bg-slate-900,
    html.dark body.tech-mobile-app #crm-user-panel,
    html.dark body.tech-mobile-app #crm-user-panel .dark\:bg-slate-900\/80,
    html.dark body.tech-mobile-app #crm-user-panel .dark\:bg-slate-900\/40,
    html.dark body.tech-mobile-app #crm-user-panel .dark\:bg-slate-900,
    html.dark body.tech-mobile-app .crm-topbar [role="menu"],
    html.dark body.tech-mobile-app .crm-topbar [role="menu"] .dark\:bg-slate-900\/80,
    html.dark body.tech-mobile-app .crm-topbar [role="menu"] .dark\:bg-slate-900\/40 {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
    }

    body.tech-mobile-app #crm-notif-panel a:hover,
    body.tech-mobile-app #crm-user-panel .crm-menu-item:hover {
        background-color: var(--tech-surface-elevated) !important;
    }

    /* Clean Circular Profile Avatar in Header (Technician Mobile Only) */
    body.tech-mobile-app #header-user-profile-pill {
        width: 34px !important;
        height: 34px !important;
        min-width: 34px !important;
        min-height: 34px !important;
        padding: 0 !important;
        gap: 0 !important;
        border-radius: 9999px !important;
        border: 1.5px solid var(--tech-border) !important;
        background-color: var(--tech-surface) !important;
        overflow: hidden !important;
        justify-content: center !important;
    }

    body.tech-mobile-app #header-user-profile-pill > img,
    body.tech-mobile-app #header-user-profile-pill > div:first-of-type {
        width: 100% !important;
        height: 100% !important;
        border-radius: 9999px !important;
    }

    body.tech-mobile-app #header-user-profile-pill > svg,
    body.tech-mobile-app #header-user-profile-pill > div.hidden {
        display: none !important;
    }

    /* Slide-out Drawer */
    body.tech-mobile-app aside {
        background-color: var(--tech-surface-alt) !important;
        border-right: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app aside .crm-sidebar-header {
        background-color: var(--tech-surface-alt) !important;
        border-bottom-color: var(--tech-border) !important;
    }

    html:not(.dark) body.tech-mobile-app aside nav a:hover,
    html:not(.dark) body.tech-mobile-app aside nav a.crm-active-link,
    html:not(.dark) body.tech-mobile-app aside nav a.crm-active-link:hover,
    body.tech-mobile-app aside a.crm-active-link {
        background-color: rgba(6, 182, 212, 0.12) !important;
        color: #0891B2 !important;
        border: 1px solid rgba(6, 182, 212, 0.35) !important;
        font-weight: 700 !important;
        border-radius: 0.75rem !important;
    }

    html.dark body.tech-mobile-app aside nav a:hover,
    html.dark body.tech-mobile-app aside nav a.crm-active-link,
    html.dark body.tech-mobile-app aside nav a.crm-active-link:hover {
        background-color: rgba(6, 182, 212, 0.16) !important;
        color: #06B6D4 !important;
        border: 1px solid rgba(6, 182, 212, 0.40) !important;
        font-weight: 700 !important;
        border-radius: 0.75rem !important;
    }

    html:not(.dark) body.tech-mobile-app aside nav a:hover svg,
    html:not(.dark) body.tech-mobile-app aside nav a:hover svg *,
    html:not(.dark) body.tech-mobile-app aside nav a.crm-active-link svg,
    html:not(.dark) body.tech-mobile-app aside nav a.crm-active-link svg *,
    body.tech-mobile-app aside a.crm-active-link svg {
        color: #0891B2 !important;
        stroke: #0891B2 !important;
    }

    html.dark body.tech-mobile-app aside nav a:hover svg,
    html.dark body.tech-mobile-app aside nav a:hover svg *,
    html.dark body.tech-mobile-app aside nav a.crm-active-link svg,
    html.dark body.tech-mobile-app aside nav a.crm-active-link svg * {
        color: #06B6D4 !important;
        stroke: #06B6D4 !important;
    }

    /* Design 5 Modular Cards across ALL Technician Mobile Modules */
    body.tech-mobile-app .tech-mobile-scope .crm-card,
    body.tech-mobile-app #main-content .crm-card {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
        border-radius: 1rem !important;
    }

    html.dark body.tech-mobile-app #main-content .bg-white,
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-900,
    html.dark body.tech-mobile-app #main-content .dark\:bg-\[\#0f172a\] {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
    }

    html.dark body.tech-mobile-app #main-content .bg-slate-50,
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-800,
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-800\/60,
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-800\/50 {
        background-color: var(--tech-surface-elevated) !important;
        border-color: var(--tech-border) !important;
    }

    body.tech-mobile-app #main-content input:not([type="checkbox"]):not([type="radio"]),
    body.tech-mobile-app #main-content select,
    body.tech-mobile-app #main-content textarea {
        background-color: var(--tech-surface-elevated) !important;
        border-color: var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    /* Design 5 Hero Shift Card, Metric Pills & Action Tiles */
    html.dark body.tech-mobile-app .tech-d5-card,
    body.tech-mobile-app .tech-d5-card,
    body.tech-mobile-app a.tech-d5-card,
    body.tech-mobile-app button.tech-d5-card {
        background-color: var(--tech-surface) !important;
        border: 1px solid var(--tech-card-border) !important;
        border-radius: 1.125rem !important;
    }

    body.tech-mobile-app .tech-mobile-scope .crm-card,
    body.tech-mobile-app #main-content .crm-card {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-card-border) !important;
        border-radius: 1rem !important;
    }

    /* Remove visible lined borders on all nested cards, stat boxes, & roster tiles on Technician Mobile */
    html.dark body.tech-mobile-app #main-content .border-slate-200,
    html.dark body.tech-mobile-app #main-content .border-slate-300,
    html.dark body.tech-mobile-app #main-content .border-slate-700,
    html.dark body.tech-mobile-app #main-content .border-slate-800,
    html.dark body.tech-mobile-app #main-content .dark\:border-slate-700,
    html.dark body.tech-mobile-app #main-content .dark\:border-slate-800,
    html.dark body.tech-mobile-app #main-content .dark\:border-slate-700\/60,
    html.dark body.tech-mobile-app #main-content .border-slate-200\/60,
    html.dark body.tech-mobile-app #main-content .border-slate-200\/80,
    html.dark body.tech-mobile-app #main-content .border-dashed,
    html:not(.dark) body.tech-mobile-app #main-content .border-slate-200,
    html:not(.dark) body.tech-mobile-app #main-content .border-slate-200\/60,
    html:not(.dark) body.tech-mobile-app #main-content .border-slate-200\/80 {
        border-color: var(--tech-card-border) !important;
    }

    /* Tinted Circular Icon Containers on Lower Overview Cards (Scanner, Projects, Jobs, Surveys) */
    body.tech-mobile-app .tech-mobile-scope .crm-card .w-11.h-11,
    body.tech-mobile-app .tech-mobile-scope .crm-card .w-10.h-10,
    body.tech-mobile-app .tech-mobile-scope .crm-card .w-9.h-9 {
        border-radius: 9999px !important;
    }

    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-blue-500,
    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-blue-600,
    body.tech-mobile-app .tech-mobile-scope .crm-card svg.dark\:text-blue-400 {
        color: var(--tech-cyan) !important;
        stroke: var(--tech-cyan) !important;
    }

    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-amber-500,
    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-amber-600 {
        color: var(--tech-amber) !important;
        stroke: var(--tech-amber) !important;
    }

    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-emerald-500,
    body.tech-mobile-app .tech-mobile-scope .crm-card svg.text-emerald-600 {
        color: var(--tech-emerald) !important;
        stroke: var(--tech-emerald) !important;
    }

    body.tech-mobile-app svg.tech-d5-svg,
    body.tech-mobile-app svg.tech-d5-svg * {
        fill: none !important;
    }

    html.dark body.tech-mobile-app .tech-d5-pill-cyan,
    body.tech-mobile-app .tech-d5-pill-cyan {
        background-color: var(--tech-cyan-bg) !important;
        border: none !important;
        color: var(--tech-cyan) !important;
    }

    html.dark body.tech-mobile-app .tech-d5-pill-amber,
    body.tech-mobile-app .tech-d5-pill-amber {
        background-color: var(--tech-amber-bg) !important;
        border: none !important;
        color: var(--tech-amber) !important;
    }

    html.dark body.tech-mobile-app .tech-d5-pill-emerald,
    body.tech-mobile-app .tech-d5-pill-emerald {
        background-color: var(--tech-emerald-bg) !important;
        border: none !important;
        color: var(--tech-emerald) !important;
    }

    html.dark body.tech-mobile-app .tech-d5-pill-slate,
    body.tech-mobile-app .tech-d5-pill-slate {
        background-color: rgba(148, 163, 184, 0.14) !important;
        border: none !important;
        color: var(--tech-muted) !important;
    }

    /* Overview Section Header Circular Icon Badges (Primary Project, Active Jobs, Pending Surveys) */
    html:not(.dark) body.tech-mobile-app .tech-mobile-scope .crm-card span.tech-overview-icon-cyan {
        background-color: rgba(8, 145, 178, 0.12) !important;
        color: #0891B2 !important;
    }

    html.dark body.tech-mobile-app .tech-mobile-scope .crm-card span.tech-overview-icon-cyan {
        background-color: rgba(6, 182, 212, 0.20) !important;
        color: #06B6D4 !important;
    }

    html:not(.dark) body.tech-mobile-app .tech-mobile-scope .crm-card span.tech-overview-icon-amber {
        background-color: rgba(234, 88, 12, 0.12) !important;
        color: #EA580C !important;
    }

    html.dark body.tech-mobile-app .tech-mobile-scope .crm-card span.tech-overview-icon-amber {
        background-color: rgba(251, 146, 60, 0.20) !important;
        color: #FB923C !important;
    }

    /* High-specificity SVG stroke & color enforcement for Design 5 pill icons */
    body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg,
    body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg *,
    body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg,
    body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg *,
    body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg,
    body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg *,
    body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg,
    body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg * {
        stroke: #0891B2 !important;
        color: #0891B2 !important;
        fill: none !important;
    }
    html.dark body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-cyan svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-cyan svg.tech-d5-svg * {
        stroke: #06B6D4 !important;
        color: #06B6D4 !important;
    }

    body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg,
    body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg *,
    body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg,
    body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg *,
    body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg,
    body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg *,
    body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg,
    body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg * {
        stroke: #EA580C !important;
        color: #EA580C !important;
        fill: none !important;
    }
    html.dark body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-amber svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-amber svg.tech-d5-svg * {
        stroke: #FB923C !important;
        color: #FB923C !important;
    }

    body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg,
    body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg *,
    body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg,
    body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg *,
    body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg,
    body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg *,
    body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg,
    body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg * {
        stroke: #16A34A !important;
        color: #16A34A !important;
        fill: none !important;
    }
    html.dark body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-emerald svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-emerald svg.tech-d5-svg * {
        stroke: #22C55E !important;
        color: #22C55E !important;
    }

    body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg,
    body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg *,
    body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg,
    body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg *,
    body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg,
    body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg *,
    body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg,
    body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg * {
        stroke: #64748B !important;
        color: #64748B !important;
        fill: none !important;
    }
    html.dark body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app button .tech-d5-pill-slate svg.tech-d5-svg *,
    html.dark body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-slate svg.tech-d5-svg * {
        stroke: #94A3B8 !important;
        color: #94A3B8 !important;
    }

    /* Consistent Borderless Tinted Round Icon Badges across ALL Technician Mobile Modules */
    body.tech-mobile-app #main-content .tech-icon-btn,
    body.tech-mobile-app #main-content .btn-icon,
    body.tech-mobile-app #main-content a[title*="Attendance"],
    body.tech-mobile-app #main-content button[title*="Attendance"],
    body.tech-mobile-app #main-content a[title*="Clock"],
    body.tech-mobile-app #main-content button[title*="Clock"],
    body.tech-mobile-app #main-content a[href^="tel:"],
    body.tech-mobile-app #main-content a[href*="maps"] {
        background-color: var(--tech-cyan-bg) !important;
        border: none !important;
        border-radius: 9999px !important;
        color: var(--tech-cyan) !important;
    }

    body.tech-mobile-app #main-content .tech-icon-btn svg,
    body.tech-mobile-app #main-content .btn-icon svg,
    body.tech-mobile-app #main-content a[href^="tel:"] svg,
    body.tech-mobile-app #main-content a[href*="maps"] svg {
        color: var(--tech-cyan) !important;
        stroke: var(--tech-cyan) !important;
    }

    body.tech-mobile-app #main-content .bg-blue-50,
    body.tech-mobile-app #main-content .dark\:bg-blue-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-blue-950\/50,
    body.tech-mobile-app #main-content .bg-indigo-50,
    body.tech-mobile-app #main-content .dark\:bg-indigo-950\/50 {
        background-color: var(--tech-cyan-bg) !important;
        border-color: transparent !important;
        color: var(--tech-cyan) !important;
    }

    body.tech-mobile-app #main-content .bg-amber-50,
    body.tech-mobile-app #main-content .dark\:bg-amber-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-amber-950\/50 {
        background-color: var(--tech-amber-bg) !important;
        border-color: transparent !important;
        color: var(--tech-amber) !important;
    }

    body.tech-mobile-app #main-content .bg-emerald-50,
    body.tech-mobile-app #main-content .dark\:bg-emerald-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-emerald-950\/50 {
        background-color: var(--tech-emerald-bg) !important;
        border-color: transparent !important;
        color: var(--tech-emerald) !important;
    }

    /* Protect Design 5 Icon Colors from app.blade.php global dark button/link svg overrides */
    html.dark body.tech-mobile-app button .tech-d5-pill-cyan svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-cyan svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-cyan svg,
    body.tech-mobile-app .tech-d5-pill-cyan svg {
        color: var(--tech-cyan) !important;
        stroke: var(--tech-cyan) !important;
    }

    html.dark body.tech-mobile-app button .tech-d5-pill-amber svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-amber svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-amber svg,
    body.tech-mobile-app .tech-d5-pill-amber svg {
        color: var(--tech-amber) !important;
        stroke: var(--tech-amber) !important;
    }

    html.dark body.tech-mobile-app button .tech-d5-pill-emerald svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-emerald svg,
    html.dark body.tech-mobile-app button.tech-d5-pill-emerald svg,
    body.tech-mobile-app .tech-d5-pill-emerald svg {
        color: var(--tech-emerald) !important;
        stroke: var(--tech-emerald) !important;
    }

    html.dark body.tech-mobile-app button .tech-d5-pill-slate svg,
    html.dark body.tech-mobile-app a .tech-d5-pill-slate svg,
    body.tech-mobile-app .tech-d5-pill-slate svg {
        color: var(--tech-slate) !important;
        stroke: var(--tech-slate) !important;
    }

    body.tech-mobile-app .tech-d5-dock {
        background-color: var(--tech-surface-alt) !important;
        border-top: 1px solid var(--tech-border) !important;
    }

    body.tech-mobile-app .tech-d5-dock button.tech-nav-tab svg,
    body.tech-mobile-app .tech-d5-dock a svg {
        fill: none !important;
    }

    html:not(.dark) body.tech-mobile-app .tech-d5-dock {
        background-color: #FFFFFF !important;
        border-top: 1px solid #E2E8F0 !important;
    }

    html:not(.dark) body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active,
    html:not(.dark) body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active svg,
    html:not(.dark) body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active svg *,
    html:not(.dark) body.tech-mobile-app .tech-d5-dock a.tech-nav-active,
    html:not(.dark) body.tech-mobile-app .tech-d5-dock a.tech-nav-active svg,
    html:not(.dark) body.tech-mobile-app .tech-d5-dock a.tech-nav-active svg * {
        color: #109DBA !important;
        stroke: #109DBA !important;
        fill: none !important;
    }

    html:not(.dark) body.tech-mobile-app .tech-d5-scan-fab {
        background: #109DBA !important;
        background-color: #109DBA !important;
        box-shadow: 0 4px 18px rgba(16, 157, 186, 0.40) !important;
        border: 3px solid #FFFFFF !important;
    }

    html:not(.dark) body.tech-mobile-app .tech-d5-scan-label {
        color: #109DBA !important;
    }

    html.dark body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active,
    html.dark body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active svg,
    html.dark body.tech-mobile-app .tech-d5-dock button.tech-nav-tab.active svg *,
    html.dark body.tech-mobile-app .tech-d5-dock a.tech-nav-active,
    html.dark body.tech-mobile-app .tech-d5-dock a.tech-nav-active svg,
    html.dark body.tech-mobile-app .tech-d5-dock a.tech-nav-active svg * {
        color: #03ACCA !important;
        stroke: #03ACCA !important;
        fill: none !important;
    }

    html.dark body.tech-mobile-app .tech-d5-dock {
        background-color: #1D2228 !important;
        border-top: 1px solid #2A303B !important;
    }

    html.dark body.tech-mobile-app .tech-d5-scan-fab {
        background: #03ACCA !important;
        background-color: #03ACCA !important;
        box-shadow: 0 4px 18px rgba(3, 172, 202, 0.45) !important;
        border: 3px solid #1D2228 !important;
    }

    /* Design 5 Color System across ALL Technician Mobile Modules (Projects, Jobs, Surveys, Workers, Scanner, Quotations, Claims, Profile) */
    body.tech-mobile-app #main-content .bg-blue-600,
    body.tech-mobile-app #main-content .bg-indigo-600,
    body.tech-mobile-app .crm-btn-primary,
    body.tech-mobile-app .btn-primary,
    body.tech-mobile-app .btn-submit-primary,
    body.tech-mobile-app .crm-filter-btn,
    body.tech-mobile-app .tech-btn-primary,
    body.tech-mobile-app button.crm-btn-primary,
    body.tech-mobile-app a.crm-btn-primary,
    body.tech-mobile-app #main-content button[type="submit"]:not(.bg-rose-600):not(.bg-red-600):not(.bg-emerald-600):not(.btn-secondary):not(.crm-menu-item):not(.tech-d5-pill-amber):not(.tech-d5-pill-emerald):not(.tech-d5-pill-slate):not([aria-pressed="false"]) {
        background-color: #06B6D4 !important;
        border-color: #06B6D4 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 14px -1px rgba(6, 182, 212, 0.35) !important;
    }

    /* Active & Inactive Language Switcher Button (English / தமிழ்) on Technician Mobile */
    body.tech-mobile-app #main-content button[name="locale"][aria-pressed="true"] {
        background: #06B6D4 !important;
        background-color: #06B6D4 !important;
        color: #ffffff !important;
        box-shadow: none !important;
    }

    html:not(.dark) body.tech-mobile-app #main-content button[name="locale"][aria-pressed="false"] {
        background-color: #FFFFFF !important;
        color: #0F172A !important;
        box-shadow: none !important;
    }

    html.dark body.tech-mobile-app #main-content button[name="locale"][aria-pressed="false"] {
        background-color: var(--tech-surface) !important;
        color: #E2E8F0 !important;
        box-shadow: none !important;
    }

    body.tech-mobile-app .crm-btn-primary:hover,
    body.tech-mobile-app .btn-primary:hover,
    body.tech-mobile-app .btn-submit-primary:hover,
    body.tech-mobile-app .crm-filter-btn:hover,
    body.tech-mobile-app .tech-btn-primary:hover {
        background-color: #0891B2 !important;
        border-color: #0891B2 !important;
    }

    /* Segmented Tabs (Day | Week | Month) on Technician Mobile Only */
    html:not(.dark) body.tech-mobile-app #main-content .tech-segmented-tabs {
        background-color: #FFFFFF !important;
        border-color: #E2E8F0 !important;
    }

    html.dark body.tech-mobile-app #main-content .tech-segmented-tabs {
        background-color: #1D2228 !important;
        border-color: #2A303B !important;
    }

    html:not(.dark) body.tech-mobile-app #main-content .tech-segmented-tabs > a.font-bold,
    html:not(.dark) body.tech-mobile-app #main-content .tech-segmented-tabs > button.font-bold,
    html:not(.dark) body.tech-mobile-app #main-content .tech-segmented-tabs > button.tech-segmented-active {
        background-color: rgba(6, 182, 212, 0.14) !important;
        color: #0891B2 !important;
        border: 1px solid #06B6D4 !important;
        box-shadow: none !important;
    }

    html.dark body.tech-mobile-app #main-content .tech-segmented-tabs > a.font-bold,
    html.dark body.tech-mobile-app #main-content .tech-segmented-tabs > button.font-bold,
    html.dark body.tech-mobile-app #main-content .tech-segmented-tabs > button.tech-segmented-active {
        background-color: rgba(6, 182, 212, 0.18) !important;
        color: #06B6D4 !important;
        border: 1px solid #06B6D4 !important;
        box-shadow: none !important;
    }

    body.tech-mobile-app #main-content .tech-segmented-tabs > a:not(.font-bold),
    body.tech-mobile-app #main-content .tech-segmented-tabs > button:not(.font-bold):not(.tech-segmented-active) {
        background-color: transparent !important;
        color: var(--tech-muted) !important;
        border: 1px solid transparent !important;
    }

    /* List Page Mobile View Filter Pills (All Projects, All Sites, Active Workers, etc.) on Technician Mobile Only */
    body.tech-mobile-app #main-content .tech-list-view-pills {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
    }

    html:not(.dark) body.tech-mobile-app #main-content .tech-list-view-pills a.tech-list-view-pill-active {
        background-color: rgba(6, 182, 212, 0.14) !important;
        border-color: #06B6D4 !important;
        color: #0891B2 !important;
    }

    html.dark body.tech-mobile-app #main-content .tech-list-view-pills a.tech-list-view-pill-active {
        background-color: rgba(6, 182, 212, 0.18) !important;
        border-color: #06B6D4 !important;
        color: #06B6D4 !important;
    }

    body.tech-mobile-app #main-content .tech-list-view-pills a.tech-list-view-pill-active span {
        background-color: transparent !important;
        color: inherit !important;
    }

    body.tech-mobile-app #main-content .text-blue-600,
    body.tech-mobile-app #main-content .dark\:text-blue-400,
    body.tech-mobile-app #main-content .text-indigo-600,
    body.tech-mobile-app #main-content .dark\:text-indigo-400 {
        color: var(--tech-cyan) !important;
    }

    body.tech-mobile-app #main-content .bg-blue-50,
    body.tech-mobile-app #main-content .dark\:bg-blue-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-blue-950\/50 {
        background-color: var(--tech-cyan-bg) !important;
        border-color: var(--tech-cyan-border) !important;
    }

    body.tech-mobile-app #main-content .bg-amber-50,
    body.tech-mobile-app #main-content .dark\:bg-amber-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-amber-950\/50 {
        background-color: var(--tech-amber-bg) !important;
        border-color: var(--tech-amber-border) !important;
    }

    body.tech-mobile-app #main-content .text-amber-600,
    body.tech-mobile-app #main-content .text-amber-700,
    body.tech-mobile-app #main-content .text-amber-800,
    body.tech-mobile-app #main-content .dark\:text-amber-300,
    body.tech-mobile-app #main-content .dark\:text-amber-400 {
        color: var(--tech-amber) !important;
    }

    body.tech-mobile-app #main-content .bg-emerald-50,
    body.tech-mobile-app #main-content .dark\:bg-emerald-950\/60,
    body.tech-mobile-app #main-content .dark\:bg-emerald-950\/50 {
        background-color: var(--tech-emerald-bg) !important;
        border-color: var(--tech-emerald-border) !important;
    }

    body.tech-mobile-app #main-content .text-emerald-600,
    body.tech-mobile-app #main-content .text-emerald-700,
    body.tech-mobile-app #main-content .text-emerald-800,
    body.tech-mobile-app #main-content .dark\:text-emerald-300,
    body.tech-mobile-app #main-content .dark\:text-emerald-400 {
        color: var(--tech-emerald) !important;
    }

    /* Tables & Modals on Mobile Technician Pages */
    body.tech-mobile-app #main-content table thead {
        background-color: var(--tech-surface-elevated) !important;
        color: var(--tech-muted) !important;
    }

    body.tech-mobile-app #main-content table tbody tr {
        border-color: var(--tech-border) !important;
    }

    body.tech-mobile-app [id*="Modal"] > div {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    /* Hardware Scanner Modal — Design 5 Dark & Light Mode on Technician Mobile */
    body.tech-mobile-app #hardwareScannerModal > div {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .bg-\[\#0F2952\] {
        background-color: var(--tech-surface-alt) !important;
        border-bottom: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .bg-\[\#0F2952\] h3 {
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .hsm-icon-btn {
        background-color: var(--tech-surface-elevated) !important;
        border: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .bg-white,
    body.tech-mobile-app #hardwareScannerModal .bg-\[\#F3F5F9\],
    body.tech-mobile-app #hardwareScannerModal .bg-slate-50 {
        background-color: var(--tech-surface-elevated) !important;
        border-color: var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .hsm-tab-btn {
        background-color: transparent !important;
        color: var(--tech-muted) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .hsm-tab-btn.bg-\[\#1453B8\],
    body.tech-mobile-app #hardwareScannerModal .hsm-tab-btn[class*="bg-[#1453B8]"],
    body.tech-mobile-app #hardwareScannerModal .hsm-tab-btn[class*="text-white"] {
        background-color: var(--tech-cyan) !important;
        color: #ffffff !important;
    }

    body.tech-mobile-app #hardwareScannerModal .hsm-primary-btn {
        background-color: var(--tech-cyan) !important;
        border-color: var(--tech-cyan) !important;
        color: #ffffff !important;
    }

    body.tech-mobile-app #hardwareScannerModal .hsm-cancel-btn {
        background-color: var(--tech-surface-elevated) !important;
        border: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
    }

    body.tech-mobile-app #hardwareScannerModal .bg-\[\#1453B8\] {
        background-color: var(--tech-cyan) !important;
        color: #ffffff !important;
    }

    body.tech-mobile-app #hardwareScannerModal p,
    body.tech-mobile-app #hardwareScannerModal span {
        color: var(--tech-text);
    }

    /* Proper Icon Design & Tinted Icon Background Badges on List Pages (/workers, /projects, /sites, /calendar, /expenses) */
    body.tech-mobile-app #main-content .btn-icon,
    body.tech-mobile-app #main-content a[title*="Attendance"],
    body.tech-mobile-app #main-content button[title*="Attendance"],
    body.tech-mobile-app #main-content a[title*="Clock"],
    body.tech-mobile-app #main-content button[title*="Clock"] {
        background-color: var(--tech-cyan-bg) !important;
        border: 1px solid var(--tech-cyan-border) !important;
        color: var(--tech-cyan) !important;
        border-radius: 0.625rem !important;
        padding: 0.45rem !important;
    }

    body.tech-mobile-app #main-content .rounded-full.bg-blue-600,
    body.tech-mobile-app #main-content .rounded-full.bg-indigo-600,
    body.tech-mobile-app #main-content .rounded-full.bg-purple-600,
    body.tech-mobile-app #main-content .rounded-full.bg-slate-700,
    body.tech-mobile-app #main-content .rounded-full.bg-blue-900\/50 {
        background-color: var(--tech-cyan-bg) !important;
        border: 1px solid var(--tech-cyan-border) !important;
        color: var(--tech-cyan) !important;
    }

    /* Unify leftover indigo/purple tab borders to Design 5 Cyan */
    body.tech-mobile-app #main-content .border-indigo-500,
    body.tech-mobile-app #main-content .border-purple-500,
    body.tech-mobile-app #main-content .border-blue-500,
    body.tech-mobile-app #main-content .dark\:border-indigo-500,
    body.tech-mobile-app #main-content .dark\:border-blue-500 {
        border-color: var(--tech-cyan) !important;
    }

    /* Crisp Status Badges */
    body.tech-mobile-app #main-content .text-green-600,
    body.tech-mobile-app #main-content .text-green-700,
    body.tech-mobile-app #main-content .dark\:text-green-400 {
        color: var(--tech-emerald) !important;
    }

    /* Calendar & Tasks Tab Buttons (.crm-tab-container & .crm-plain-tab) — Design 5 Surface (#1D2228 Dark / #FFFFFF Light) */
    body.tech-mobile-app #main-content .crm-tab-container {
        background-color: var(--tech-surface) !important;
        border: 1px solid var(--tech-border) !important;
        border-radius: 0.75rem !important;
        padding: 0.5rem 0.625rem !important;
    }

    body.tech-mobile-app #main-content .crm-plain-tab {
        background-color: var(--tech-surface) !important;
        border-color: var(--tech-border) !important;
        color: var(--tech-muted) !important;
        border-radius: 0.5rem !important;
        padding: 0.375rem 0.75rem !important;
        min-height: 30px !important;
    }

    html:not(.dark) body.tech-mobile-app #main-content .crm-plain-tab.active {
        background-color: rgba(6, 182, 212, 0.14) !important;
        border-color: #06B6D4 !important;
        color: #0891B2 !important;
    }

    html.dark body.tech-mobile-app #main-content .crm-plain-tab.active {
        background-color: rgba(6, 182, 212, 0.18) !important;
        border-color: #06B6D4 !important;
        color: #06B6D4 !important;
    }

    body.tech-mobile-app #main-content .crm-plain-tab.active .crm-tab-count {
        background-color: #06B6D4 !important;
        color: #ffffff !important;
    }

    /* Active Modal/Split Tabs (.crm-tab-active: Worker Attendance, Work Output, Single/Bulk Worker) on Technician Mobile Only */
    body.tech-mobile-app .crm-tab-active,
    html.dark body.tech-mobile-app .crm-tab-active,
    html:not(.dark) body.tech-mobile-app .crm-tab-active,
    body.tech-mobile-app button.crm-tab-active {
        background-color: #06B6D4 !important;
        border-color: #06B6D4 !important;
        color: #ffffff !important;
    }

    body.tech-mobile-app .crm-tab-active span,
    body.tech-mobile-app .crm-tab-active svg {
        color: #ffffff !important;
        stroke: #ffffff !important;
    }

    /* Project Creation Wizard Step 3 BOM Table & Close/Remove Button Mobile Fix */
    body.tech-mobile-app #main-content button.btn-close,
    body.tech-mobile-app #main-content .btn-icon.btn-close {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        max-width: 32px !important;
        min-height: 32px !important;
        max-height: 32px !important;
        padding: 0 !important;
        flex: 0 0 32px !important;
        border-radius: 0.5rem !important;
    }

    body.tech-mobile-app #main-content td.tech-bom-remove-cell button.btn-close,
    body.tech-mobile-app #main-content button.btn-close[aria-label*="Remove"] {
        background-color: rgba(244, 63, 94, 0.12) !important;
        border: 1px solid rgba(244, 63, 94, 0.35) !important;
        color: #f43f5e !important;
    }

    body.tech-mobile-app #main-content td.tech-bom-remove-cell button.btn-close svg,
    body.tech-mobile-app #main-content button.btn-close[aria-label*="Remove"] svg {
        color: #f43f5e !important;
        stroke: #f43f5e !important;
        width: 14px !important;
        height: 14px !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table {
        display: block !important;
        width: 100% !important;
        border: none !important;
        background: transparent !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table thead {
        display: none !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody {
        display: block !important;
        width: 100% !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr {
        position: relative !important;
        display: grid !important;
        grid-template-columns: 70px 82px minmax(0, 1fr) !important;
        gap: 0.5rem !important;
        padding: 0.75rem 0 !important;
        margin: 0 !important;
        border: none !important;
        border-bottom: 1px solid var(--tech-border) !important;
        border-radius: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr:last-child {
        border-bottom: none !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td {
        display: block !important;
        width: 100% !important;
        max-width: 100% !important;
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td::before {
        content: none !important;
        display: none !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td:nth-child(1) {
        grid-column: 1 / -1 !important;
        grid-row: 1 !important;
        padding-right: 2.5rem !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td:nth-child(2) {
        grid-column: 1 !important;
        grid-row: 2 !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td:nth-child(3) {
        grid-column: 2 !important;
        grid-row: 2 !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td:nth-child(4) {
        grid-column: 3 !important;
        grid-row: 2 !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td:nth-child(5) {
        grid-column: 1 / -1 !important;
        grid-row: 3 !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table td.tech-bom-remove-cell {
        position: absolute !important;
        top: 0.75rem !important;
        right: 0 !important;
        width: auto !important;
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }

    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td input,
    body.tech-mobile-app #main-content table.tech-bom-table tbody tr > td select {
        width: 100% !important;
        min-height: 36px !important;
    }
}
</style>
