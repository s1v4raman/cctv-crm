{{-- Design 5 (Modular Shift-Card & Metric Pills) — Strictly scoped to Technician Mobile App (< 1024px) --}}
<style>
@media (max-width: 1023px) {
    html:not(.dark):has(body.tech-mobile-app),
    html:not(.dark) body.tech-mobile-app {
        --tech-bg: #F3F5F8;
        --tech-surface: #FFFFFF;
        --tech-surface-alt: #FFFFFF;
        --tech-surface-elevated: #F8FAFC;
        --tech-border: #E2E8F0;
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
        --page-bg: #F3F5F8;
        --card-bg: #FFFFFF;
        --card-border: #E2E8F0;
        --text-main: #0F172A;
        --text-muted: #64748B;
        --crm-accent: #0891B2;
    }

    html.dark:has(body.tech-mobile-app),
    html.dark body.tech-mobile-app {
        --tech-bg: #141619;
        --tech-surface: #1E2229;
        --tech-surface-alt: #181B21;
        --tech-surface-elevated: #252A33;
        --tech-border: #2A303B;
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
        --page-bg: #141619;
        --card-bg: #1E2229;
        --card-border: #2A303B;
        --text-main: #F1F5F9;
        --text-muted: #94A3B8;
        --crm-accent: #06B6D4;
    }

    body.tech-mobile-app #main-content {
        background-color: var(--tech-bg) !important;
        color: var(--tech-text) !important;
        padding-bottom: 6rem !important;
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
        background-color: var(--tech-surface-alt) !important;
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
    body.tech-mobile-app .crm-topbar .btn-icon {
        background-color: var(--tech-surface) !important;
        border: 1px solid var(--tech-border) !important;
        color: var(--tech-text) !important;
        border-radius: 0.75rem !important;
    }

    body.tech-mobile-app .crm-topbar button[aria-label*="Search"],
    body.tech-mobile-app .crm-topbar button[title="Search"] {
        color: var(--tech-muted) !important;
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

    body.tech-mobile-app aside a.crm-active-link {
        background-color: var(--tech-cyan-bg) !important;
        color: var(--tech-cyan) !important;
        border: 1px solid var(--tech-cyan-border) !important;
        font-weight: 700 !important;
        border-radius: 0.75rem !important;
    }

    body.tech-mobile-app aside a.crm-active-link svg {
        color: var(--tech-cyan) !important;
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
    html.dark body.tech-mobile-app #main-content .dark\:bg-slate-950,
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
    body.tech-mobile-app .tech-d5-card {
        background-color: var(--tech-surface);
        border: 1px solid var(--tech-border);
        border-radius: 1.125rem;
    }

    body.tech-mobile-app .tech-d5-pill-cyan {
        background-color: var(--tech-cyan-bg) !important;
        border: 1px solid var(--tech-cyan-border) !important;
        color: var(--tech-cyan) !important;
    }

    body.tech-mobile-app .tech-d5-pill-amber {
        background-color: var(--tech-amber-bg) !important;
        border: 1px solid var(--tech-amber-border) !important;
        color: var(--tech-amber) !important;
    }

    body.tech-mobile-app .tech-d5-pill-emerald {
        background-color: var(--tech-emerald-bg) !important;
        border: 1px solid var(--tech-emerald-border) !important;
        color: var(--tech-emerald) !important;
    }

    body.tech-mobile-app .tech-d5-dock {
        background-color: var(--tech-surface-alt) !important;
        border-top: 1px solid var(--tech-border) !important;
    }

    body.tech-mobile-app .tech-d5-scan-fab {
        background: linear-gradient(135deg, #06B6D4 0%, #0891B2 100%) !important;
        box-shadow: 0 6px 20px rgba(6, 182, 212, 0.42) !important;
        border: 3px solid var(--tech-surface-alt) !important;
    }

    /* Design 5 Color System across ALL Technician Mobile Modules (Projects, Jobs, Surveys, Workers, Scanner, Quotations, Claims) */
    body.tech-mobile-app #main-content .bg-blue-600,
    body.tech-mobile-app #main-content .bg-indigo-600 {
        background-color: var(--tech-cyan) !important;
        border-color: var(--tech-cyan) !important;
        color: #ffffff !important;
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
}
</style>
