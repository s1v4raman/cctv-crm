@php
    $isDarkServer = false;
    $lockedPortal = config('app.login_portal');
    $activeLoginPortal = $portal ?? $lockedPortal ?? 'admin';
    $isTechApp = $activeLoginPortal === 'technician';
    $pwaManifestUrl = $isTechApp ? url('/field/manifest.webmanifest') : url('/manifest.json');
    $pwaAppTitle = $isTechApp ? 'PIT FIELD' : 'PIT ADMIN';
    $pwaAppleIcon = $isTechApp ? asset('icons/field-192.png') : asset('icons/icon-192x192.png');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full {{ $isDarkServer ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Sign In - Precision IT Systems ERP Operations</title>

    <!-- Favicon / App Icon -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ filemtime(public_path('favicon.png')) }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ filemtime(public_path('favicon.ico')) }}">
    <link rel="apple-touch-icon" href="{{ $pwaAppleIcon }}">

    <!-- PWA Web App Manifest & Mobile Meta Tags -->
    <link rel="manifest" href="{{ $pwaManifestUrl }}">
    <meta name="theme-color" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ $pwaAppTitle }}">


    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <x-crm-theme-init />
    <script>
        // Login page right panel always defaults to Light Mode until the user toggles it
        document.documentElement.classList.remove('dark');
        document.documentElement.setAttribute('data-theme', 'light');
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', '#ffffff');
        document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]')?.setAttribute('content', 'default');
    </script>

    <x-tamil-font />
    <x-tamil-input-script />

    <style>
        :root {
            --crm-accent: #1766cf !important;
            --crm-accent-hover: #1252a8 !important;
            --brand-blue: #1766cf !important;
            --brand-blue-hover: #1252a8 !important;
        }

        * { font-family: var(--font-sans); }

        /* ══════════════════════════════════════════════════════════════
           LEFT PANEL — always dark regardless of theme mode
           ══════════════════════════════════════════════════════════════ */
        .login-hero-panel {
            background: #0F172A !important;
            background-color: #0F172A !important;
            position: relative;
            overflow: hidden;
        }
        .login-hero-panel::before,
        .login-hero-panel .orb,
        .login-hero-panel .grid-overlay {
            display: none !important;
        }
        @keyframes heroShift {
            0%, 100% { transform: translate(0, 0); }
            33%  { transform: translate(2%, -1.5%); }
            66%  { transform: translate(-1%, 1%); }
        }

        /* Floating orbs */
        .orb { position: absolute; border-radius: 50%; filter: blur(90px); opacity: 0.35; animation: orbFloat 18s ease-in-out infinite; pointer-events: none; }
        .orb-1 { width: 280px; height: 280px; background: rgba(37, 99, 235, 0.18); top: 8%; left: 5%; }
        .orb-2 { width: 220px; height: 220px; background: rgba(99, 102, 241, 0.14); bottom: 12%; right: 8%; animation-delay: -6s; }
        .orb-3 { width: 180px; height: 180px; background: rgba(14, 165, 233, 0.10); top: 55%; left: 35%; animation-delay: -12s; }
        @keyframes orbFloat {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25%  { transform: translate(25px, -18px) scale(1.04); }
            50%  { transform: translate(-15px, 25px) scale(0.96); }
            75%  { transform: translate(18px, 15px) scale(1.02); }
        }

        /* Subtle grid */
        .grid-overlay {
            position: absolute; inset: 0; pointer-events: none;
            background-image:
                linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
            background-size: 56px 56px;
            mask-image: radial-gradient(ellipse at center, black 25%, transparent 72%);
            -webkit-mask-image: radial-gradient(ellipse at center, black 25%, transparent 72%);
        }

        /* Glass card (left panel illustration wrapper) */
        .glass-card {
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        /* Stat pills on left panel */
        .stat-pill {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.10);
            backdrop-filter: blur(8px);
            transition: all 0.3s ease;
        }
        .stat-pill:hover {
            background: rgba(255, 255, 255, 0.10);
            border-color: rgba(37, 99, 235, 0.35);
            transform: translateY(-2px);
        }

        /* Live pulse dot */
        .live-dot { width: 6px; height: 6px; background: #22c55e; border-radius: 50%; position: relative; flex-shrink: 0; }
        .live-dot::after { content: ''; position: absolute; inset: -3px; border-radius: 50%; background: rgba(34, 197, 94, 0.3); animation: livePulse 2s ease-in-out infinite; }
        @keyframes livePulse { 0%, 100% { transform: scale(1); opacity: 0.6; } 50% { transform: scale(1.6); opacity: 0; } }


        /* ══════════════════════════════════════════════════════════════
           RIGHT PANEL — adapts to light / dark
           All rules use !important to override crm-theme-init injections
           ══════════════════════════════════════════════════════════════ */

        /* --- LIGHT MODE --- */
        html:not(.dark) .form-panel { background: #f8fafc !important; }
        html:not(.dark) .form-panel .fp-heading  { color: #0f172a !important; }
        html:not(.dark) .form-panel .fp-subtext  { color: #64748b !important; }
        html:not(.dark) .form-panel .fp-label    { color: #334155 !important; }
        html:not(.dark) .form-panel .fp-muted    { color: #94a3b8 !important; }
        html:not(.dark) .form-panel .fp-footer   { color: #64748b !important; }

        html:not(.dark) .login-input {
            background: #ffffff !important;
            border: 1.5px solid #e2e8f0 !important;
            color: #0f172a !important;
        }
        html:not(.dark) .login-input:focus {
            background: #ffffff !important;
            border-color: #1766cf !important;
            box-shadow: 0 0 0 3px rgba(23, 102, 207, 0.14) !important;
        }
        html:not(.dark) input:-webkit-autofill,
        html:not(.dark) input:-webkit-autofill:hover,
        html:not(.dark) input:-webkit-autofill:focus {
            -webkit-text-fill-color: #0f172a !important;
            -webkit-box-shadow: 0 0 0 1000px #eef4fc inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        html:not(.dark) .login-input::placeholder { color: #94a3b8 !important; }

        html:not(.dark) .tab-bar { background: #f1f5f9 !important; border: 1.5px solid #e2e8f0 !important; }
        html:not(.dark) .tab-btn { color: #64748b !important; font-weight: 600 !important; }
        html:not(.dark) .tab-btn:hover { color: #0f172a !important; background: rgba(255,255,255,0.7) !important; }
        html:not(.dark) .tab-btn.tab-btn-active { 
            background: #1766cf !important; 
            color: #ffffff !important; 
            font-weight: 700 !important; 
            border: 1px solid #1252a8 !important; 
            box-shadow: 0 1px 4px rgba(23,102,207,0.3) !important; 
        }
        html:not(.dark) .tab-btn.tab-btn-active svg {
            stroke: #ffffff !important;
            color: #ffffff !important;
        }

        /* Google Workspace button in Light Mode */
        html:not(.dark) .google-btn { 
            background: #ffffff !important; 
            border: 1.5px solid #cbd5e1 !important; 
        }
        html:not(.dark) .google-btn,
        html:not(.dark) .google-btn span { 
            color: #0f172a !important; 
            font-weight: 600 !important; 
        }
        html:not(.dark) .google-btn:hover { 
            background: #f8fafc !important; 
            border-color: #94a3b8 !important; 
            box-shadow: 0 2px 8px rgba(0,0,0,0.06) !important; 
        }

        html:not(.dark) .divider-line { border-color: #e2e8f0 !important; }
        html:not(.dark) .divider-text { color: #94a3b8 !important; background: #f8fafc !important; }


        html:not(.dark) .info-banner { background: linear-gradient(135deg, #eef4fc 0%, #dce8fa 100%) !important; border: 1px solid rgba(23,102,207,0.22) !important; }
        html:not(.dark) .info-banner .ib-icon-wrap { background: rgba(23,102,207,0.12) !important; }
        html:not(.dark) .info-banner .ib-icon { color: #1766cf !important; }
        html:not(.dark) .info-banner .ib-title { color: #1766cf !important; }
        html:not(.dark) .info-banner .ib-text { color: #475569 !important; }

        html:not(.dark) .theme-toggle { background: #ffffff !important; border: 1.5px solid #cbd5e1 !important; color: #0f172a !important; }
        html:not(.dark) .theme-toggle:hover { background: #f1f5f9 !important; border-color: #94a3b8 !important; }
        html:not(.dark) .theme-toggle svg { color: #0f172a !important; stroke: #0f172a !important; }
        html:not(.dark) .portal-badge-staff { background: #eef4fc !important; border: 1.5px solid rgba(23,102,207,0.22) !important; color: #1766cf !important; font-weight: 700 !important; }

        html:not(.dark) .chk-label { color: #64748b !important; }
        html:not(.dark) body a.forgot-link { color: #1766cf !important; font-weight: 600 !important; }
        html:not(.dark) body a.forgot-link:hover { color: #1252a8 !important; text-decoration: underline !important; }
        html:not(.dark) body a.frontview-link { color: #475569 !important; font-weight: 600 !important; text-decoration: none !important; }
        html:not(.dark) body a.frontview-link:hover { color: #1766cf !important; text-decoration: underline !important; }
        html:not(.dark) body a.frontview-link svg { color: currentColor !important; stroke: currentColor !important; }
        html:not(.dark) .login-alert-error { background: #fef2f2 !important; border: 1px solid #fecaca !important; color: #b91c1c !important; }
        html:not(.dark) .login-alert-success { background: #f0fdf4 !important; border: 1px solid #bbf7d0 !important; color: #15803d !important; }

        /* Mobile phone touch targets (< 768px): inputs 52px, text 16px to prevent iOS auto-zoom */
        @media (max-width: 767px) {
            .login-input {
                min-height: 52px !important;
                height: 52px !important;
                font-size: 16px !important;
            }
            .btn-primary-login {
                min-height: 52px !important;
                font-size: 16px !important;
                font-weight: 700 !important;
                touch-action: manipulation !important;
            }
            .google-btn {
                min-height: 48px !important;
                font-size: 15px !important;
                touch-action: manipulation !important;
            }
            .tab-btn {
                min-height: 44px !important;
                font-size: 14px !important;
                touch-action: manipulation !important;
            }
            .pwd-toggle {
                min-width: 44px !important;
                min-height: 44px !important;
            }
        }

        /* Hide browser native password reveal and clear buttons (Microsoft Edge & IE) to avoid double/overlapping icons */
        input::-ms-reveal,
        input::-ms-clear {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }

        /* Hide WebKit auto-fill credentials button overlay */
        input::-webkit-credentials-auto-fill-button {
            visibility: hidden !important;
            pointer-events: none !important;
            position: absolute !important;
            right: 0 !important;
        }

        /* Hide x-cloak immediately before Alpine boots */
        [x-cloak] {
            display: none !important;
        }

        /* Password toggle button styling */
        .pwd-toggle {
            transition: all 0.15s ease-in-out;
            border-radius: 6px;
        }
        html:not(.dark) .pwd-toggle {
            color: #334155 !important;
            stroke: #334155 !important;
            background-color: #f1f5f9 !important;
            border: 1px solid #cbd5e1 !important;
        }
        html:not(.dark) .pwd-toggle:hover {
            color: #0f172a !important;
            stroke: #0f172a !important;
            background-color: #e2e8f0 !important;
            border-color: #94a3b8 !important;
        }
        html:not(.dark) .pwd-toggle:focus-visible {
            outline: 2px solid #2563eb !important;
            outline-offset: 1px;
        }

        /* Icons in Light Mode — Black */
        html:not(.dark) .input-icon { color: #000000 !important; stroke: #000000 !important; }
        html:not(.dark) .tab-btn svg { color: #000000 !important; stroke: #000000 !important; }


        /* --- DARK MODE --- */
        html.dark .form-panel { background: #0f172a !important; }
        html.dark .form-panel .fp-heading  { color: #ffffff !important; }
        html.dark .form-panel .fp-subtext  { color: #94a3b8 !important; }
        html.dark .form-panel .fp-label    { color: #e2e8f0 !important; }
        html.dark .form-panel .fp-muted    { color: #94a3b8 !important; }
        html.dark .form-panel .fp-footer   { color: #94a3b8 !important; }

        html.dark .login-input {
            background: #1e293b !important;
            border: 1.5px solid #334155 !important;
            color: #ffffff !important;
        }
        html.dark .login-input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(79, 108, 168, 0.28) !important;
            background: #1e293b !important;
        }
        html.dark .login-input::placeholder { color: #64748b !important; }

        /* Role Navigation Tabs in Dark Mode: Crisp, high-contrast, beautiful */
        html.dark .tab-bar { background: #0b1329 !important; border: 1.5px solid #1e293b !important; }
        html.dark .tab-btn { color: #cbd5e1 !important; font-weight: 600 !important; }
        html.dark .tab-btn:hover { color: #ffffff !important; background: #1e293b !important; }
        html.dark .tab-btn.tab-btn-active { 
            background: #1766cf !important; 
            color: #ffffff !important; 
            font-weight: 700 !important; 
            border: 1px solid #2a3f73 !important; 
            box-shadow: 0 2px 10px rgba(23,102,207,0.45) !important; 
        }
        html.dark .tab-btn.tab-btn-active svg {
            stroke: #ffffff !important;
            color: #ffffff !important;
        }

        /* Google Workspace button in Dark Mode */
        html.dark .google-btn { background: #1e293b !important; border: 1.5px solid #3b4b68 !important; }
        html.dark .google-btn,
        html.dark .google-btn span { color: #ffffff !important; font-weight: 600 !important; }
        html.dark .google-btn:hover { background: #28374f !important; border-color: #60a5fa !important; box-shadow: 0 2px 10px rgba(0,0,0,0.3) !important; }

        html.dark .divider-line { border-color: #334155 !important; }
        html.dark .divider-text { color: #94a3b8 !important; background: #0f172a !important; }


        html.dark .info-banner { background: linear-gradient(135deg, rgba(23,102,207,0.45) 0%, rgba(49,46,129,0.28) 100%) !important; border: 1px solid rgba(59,130,246,0.45) !important; }
        html.dark .info-banner .ib-icon-wrap { background: rgba(23, 102, 207, 0.55) !important; }
        html.dark .info-banner .ib-icon { color: #6fa8f5 !important; }
        html.dark .info-banner .ib-title { color: #dbe6fa !important; }
        html.dark .info-banner .ib-text { color: #cbd5e1 !important; }

        /* Theme Toggle & Badges in Dark Mode */
        html.dark .theme-toggle { background: #1e293b !important; border: 1.5px solid #475569 !important; color: #fbbf24 !important; }
        html.dark .theme-toggle:hover { background: #263450 !important; border-color: #fbbf24 !important; }
        html.dark .theme-toggle svg { color: #fbbf24 !important; stroke: #fbbf24 !important; }
        html.dark .theme-toggle svg circle { fill: #fbbf24 !important; stroke: #fbbf24 !important; }

        html.dark .portal-badge-staff { 
            background: rgba(23, 102, 207, 0.65) !important; 
            border: 1.5px solid #3b82f6 !important; 
            color: #dbe6fa !important; 
            font-weight: 700 !important; 
            box-shadow: 0 0 10px rgba(23, 102, 207, 0.45) !important; 
        }

        html.dark .chk-label { color: #cbd5e1 !important; }
        html.dark body a.forgot-link { color: #6fa8f5 !important; font-weight: 600 !important; }
        html.dark body a.forgot-link:hover { color: #b4c6eb !important; text-decoration: underline !important; }
        html.dark body a.frontview-link { color: #cbd5e1 !important; font-weight: 600 !important; text-decoration: none !important; }
        html.dark body a.frontview-link:hover { color: #6fa8f5 !important; text-decoration: underline !important; }
        html.dark body a.frontview-link svg { color: currentColor !important; stroke: currentColor !important; }
        html.dark .login-alert-error { background: rgba(153, 27, 27, 0.25) !important; border: 1px solid rgba(248, 113, 113, 0.3) !important; color: #fca5a5 !important; }
        html.dark .login-alert-success { background: rgba(22, 101, 52, 0.25) !important; border: 1px solid rgba(74, 222, 128, 0.3) !important; color: #86efac !important; }

        /* Icons in Dark Mode — White / Light Slate */
        html.dark .input-icon { color: #94a3b8 !important; stroke: #94a3b8 !important; }
        /* Password toggle button in Dark / Night Mode — Vibrant High-Contrast Sky Blue */
        html.dark .pwd-toggle {
            color: #38bdf8 !important;
            stroke: #38bdf8 !important;
            background-color: rgba(30, 41, 59, 0.85) !important;
            border: 1px solid rgba(56, 189, 248, 0.4) !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.3) !important;
        }
        html.dark .pwd-toggle:hover {
            color: #ffffff !important;
            stroke: #ffffff !important;
            background-color: #1766cf !important;
            border-color: #3b82f6 !important;
            box-shadow: 0 0 10px rgba(23, 102, 207, 0.5) !important;
        }
        html.dark .pwd-toggle svg {
            stroke: currentColor !important;
            color: currentColor !important;
        }
        html.dark .pwd-toggle:hover svg {
            stroke: #ffffff !important;
            color: #ffffff !important;
        }
        html.dark .pwd-toggle:focus-visible {
            outline: 2px solid #38bdf8 !important;
            outline-offset: 1px;
        }

        /* Dark mode browser autofill fix */
        html.dark input:-webkit-autofill,
        html.dark input:-webkit-autofill:hover, 
        html.dark input:-webkit-autofill:focus {
            -webkit-text-fill-color: #ffffff !important;
            -webkit-box-shadow: 0 0 0 1000px #1e293b inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        html.dark .tab-btn svg { color: #cbd5e1 !important; stroke: #cbd5e1 !important; }


        /* ══════════════════════════════════════════════════════════════
           SHARED COMPONENTS
           ══════════════════════════════════════════════════════════════ */
        .login-input { transition: all 0.2s ease; outline: none; }
        .login-input-with-icon { padding-left: 2.75rem !important; }

        html body button.btn-primary-login {
            background: #1766cf !important;
            background-color: #1766cf !important;
            border: 1px solid #1252a8 !important;
            color: #ffffff !important;
            font-weight: 700;
            transition: all 0.25s ease; position: relative; overflow: hidden;
        }
        html body button.btn-primary-login:hover {
            background: #1252a8 !important;
            background-color: #1252a8 !important;
            transform: translateY(-1px);
            box-shadow: 0 8px 24px -4px rgba(23, 102, 207, 0.4) !important;
        }
        .btn-primary-login:active { transform: translateY(0); }
        .btn-primary-login::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.12) 0%, transparent 50%);
            pointer-events: none;
        }

        .google-btn, .tab-btn { transition: all 0.2s ease; }
        .google-btn:hover { transform: translateY(-1px); }

        /* Entrance animation */
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(14px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .anim { animation: fadeInUp 0.45s ease-out forwards; opacity: 0; }
        .anim-d1 { animation-delay: 0.08s; }
        .anim-d2 { animation-delay: 0.16s; }
        .anim-d3 { animation-delay: 0.24s; }
        .anim-d4 { animation-delay: 0.32s; }
        .anim-d5 { animation-delay: 0.40s; }

        .tab-bar.tab-bar-fit { grid-template-columns: auto auto auto minmax(0, 1fr); }
        .tab-bar.tab-bar-fit .tab-btn { padding-left: 0.25rem; padding-right: 0.25rem; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 4px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
    </style>
</head>

{{-- Each portal shows only its own sign-in tabs: the office (/login) admin and employee, the field (/field/login) technician. A local server locked to one portal (LOGIN_PORTAL) shows it at /login. --}}
@php($lockedPortal = config('app.login_portal'))
@php($portal ??= $lockedPortal ?? 'admin')
@php($loginTabs = \App\Http\Middleware\EnforceLoginPortal::ROLES[$portal])
@php($openTab = session('login_portal') ?? request('portal'))
@php($staffHeading = $portal === 'admin' ? 'Admin & Employee Sign In' : __('Technician Sign In'))
@php($staffBadge = match (true) { $portal === 'technician' => $lockedPortal ? __('Technician Server') : __('Field Team'), (bool) $lockedPortal => 'Admin Server', default => 'Staff & Admin' })
{{-- The office page's email form posts to /login, the field page's to /field/login --}}
@php($signInAction = $portal === 'technician' && !$lockedPortal ? route('field.login.post') : route('login'))
@php($homeUrl = $portal === 'technician' ? route('home', ['portal' => 'field']) : route('home'))
<body class="h-full antialiased"
      x-data="{
          portal: {{ Js::from(in_array($openTab, $loginTabs, true) ? $openTab : $loginTabs[0]) }},
          showPassword: false,
          isDarkMode: document.documentElement.classList.contains('dark'),
          setRole(role) {
              this.portal = role;
          }
      }">

    <div class="min-h-screen flex flex-col lg:flex-row">

        {{-- ═══════════════════════════════════════════════════════════
             LEFT PANEL — Brand showcase (always dark aesthetic)
             ═══════════════════════════════════════════════════════════ --}}
        <div class="hidden lg:flex w-1/2 login-hero-panel flex-col justify-between relative min-h-screen select-none">
            
            <div class="orb orb-1"></div>
            <div class="orb orb-2"></div>
            <div class="orb orb-3"></div>
            <div class="grid-overlay"></div>

            <!-- Content -->
            <div class="relative z-10 flex flex-col justify-between h-full p-8 lg:p-10 xl:p-14">
                
                <!-- Top: Brand -->
                <div class="anim">
                    <a href="{{ $homeUrl }}" class="flex items-center gap-4 group" title="Precision IT Systems Operations ERP">
                        <img src="{{ asset('logo-dark.png') }}?v={{ filemtime(public_path('logo-dark.png')) }}" alt="Precision IT Systems" width="224" height="56" class="h-12 xl:h-14 w-auto max-w-[280px] shrink-0 group-hover:scale-105 transition-transform duration-200">
                        <span class="inline-flex items-center px-2.5 py-1 rounded text-[11px] font-bold uppercase tracking-wider bg-white/10 text-slate-300 border border-white/10">Operations ERP</span>
                    </a>
                </div>

                <!-- Center: Headline + Illustration -->
                <div class="flex-1 flex flex-col justify-center py-8 max-w-lg">
                    
                    <div class="anim anim-d1">
                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full stat-pill text-xs text-sky-300 font-medium mb-6">
                            <span>CCTV Installation &amp; Service ERP</span>
                        </div>
                    </div>

                    <h2 class="text-3xl xl:text-[2.5rem] font-extrabold text-white leading-[1.15] tracking-tight anim anim-d2">
                        Enterprise CCTV<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-sky-300 to-cyan-400">
                            Operations Hub
                        </span>
                    </h2>

                    <p class="text-[13px] text-slate-400 mt-4 leading-relaxed max-w-sm anim anim-d3">
                        Manage installations, dispatch technicians, track inventory, and monitor field operations — all from one unified platform.
                    </p>

                    <!-- Illustration -->
                    <div class="mt-8 anim anim-d4">
                        <div class="glass-card rounded-xl p-2.5 max-w-md">
                            <img src="{{ asset('images/staff_erp_illustration.jpg') }}" 
                                 alt="Precision IT CCTV Enterprise ERP Operations"
                                 class="w-full h-auto object-contain rounded-lg block">
                        </div>
                    </div>
                </div>

                <!-- Bottom: Stats + Security -->
                <div class="anim anim-d5">
                    <div class="flex flex-wrap gap-2.5 mb-5">
                        <div class="stat-pill rounded-lg px-4 py-2.5 text-center min-w-[95px]">
                            <div class="text-lg font-extrabold text-white leading-tight">Sales</div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider mt-0.5">Leads &amp; Quotes</div>
                        </div>
                        <div class="stat-pill rounded-lg px-4 py-2.5 text-center min-w-[95px]">
                            <div class="text-lg font-extrabold text-white leading-tight">Field</div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider mt-0.5">Jobs &amp; Dispatch</div>
                        </div>
                        <div class="stat-pill rounded-lg px-4 py-2.5 text-center min-w-[95px]">
                            <div class="text-lg font-extrabold text-white leading-tight">GST</div>
                            <div class="text-[11px] text-slate-400 font-semibold uppercase tracking-wider mt-0.5">Billing &amp; Payroll</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Role-based access for admins, staff &amp; technicians</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- ═══════════════════════════════════════════════════════════
             RIGHT PANEL — Login form (light / dark adaptive)
             ═══════════════════════════════════════════════════════════ --}}
        <div class="w-full lg:w-1/2 flex flex-col form-panel min-h-screen">

            <!-- Top Bar -->
            <div class="flex items-center justify-between px-6 sm:px-8 lg:px-10 xl:px-12 pt-6 sm:pt-8">
                <!-- Mobile logo -->
                <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 lg:hidden">
                    <img src="{{ asset('logo.png') }}?v={{ filemtime(public_path('logo.png')) }}" alt="Precision IT Systems" width="179" height="48" class="h-10 sm:h-11 w-auto max-w-[220px] shrink-0 dark:hidden">
                    <img src="{{ asset('logo-dark.png') }}?v={{ filemtime(public_path('logo-dark.png')) }}" alt="Precision IT Systems" width="179" height="48" class="h-10 sm:h-11 w-auto max-w-[220px] shrink-0 hidden dark:block">
                </a>
                <div class="hidden lg:block"></div>

                <div class="flex items-center gap-2.5">
                    <button @click="isDarkMode = window.crmToggleTheme()" 
                            type="button" 
                            class="theme-toggle hidden lg:inline-flex items-center justify-center w-9 h-9 rounded-lg transition-all duration-200 cursor-pointer" 
                            :title="isDarkMode ? 'Switch to Light Mode' : 'Switch to Dark Mode'" 
                            aria-label="Toggle dark/light mode">
                        <svg x-show="isDarkMode" x-cloak class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="5" fill="currentColor"/>
                            <line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
                            <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                            <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
                            <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
                        </svg>
                        <svg x-show="!isDarkMode" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                        </svg>
                    </button>

                    <span class="text-[11px] font-semibold px-2.5 py-1 rounded-md transition-colors duration-200 portal-badge-staff">
                        {{ $portal === 'admin' && !$lockedPortal ? 'Staff & Admin ERP' : $staffBadge }}
                    </span>
                </div>
            </div>

            <!-- Main Form Container -->
            <div class="flex-1 flex items-center justify-center px-6 sm:px-8 lg:px-10 xl:px-12 py-6">
                <div class="w-full max-w-[420px]">
                    
                    <!-- Heading -->
                    <div class="mb-7 anim">
                        <h1 class="text-2xl font-extrabold fp-heading tracking-tight">
                            {{ $staffHeading }}
                        </h1>
                        <p class="text-sm fp-subtext mt-1.5">
                            {{ __('Sign in to your Operations ERP account') }}
                        </p>
                    </div>

                    <!-- Status & Validation Alerts -->
                    @if (session('status'))
                        <div class="mb-5 p-3 rounded-lg login-alert-success text-xs font-semibold flex items-center gap-2 anim">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-5 p-3 rounded-lg login-alert-error text-xs font-semibold space-y-1.5 anim">
                            @foreach ($errors->all() as $error)
                                <div class="flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>{{ $error }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (count($loginTabs) > 1)
                    <!-- Role Tabs -->
                    <div class="anim anim-d1">
                        <div @class([
                            'tab-bar grid gap-1 p-1 rounded-xl mb-6',
                            count($loginTabs) === 2 ? 'grid-cols-2' : 'grid-cols-3',
                        ])>
                            @if (in_array('admin', $loginTabs, true))
                            <button type="button"
                                    class="tab-btn py-2 px-2 rounded-lg text-xs font-semibold text-center cursor-pointer"
                                    :class="portal === 'admin' ? 'tab-btn-active' : ''"
                                    @click="setRole('admin')">
                                Admin
                            </button>
                            @endif
                            @if (in_array('technician', $loginTabs, true))
                            <button type="button"
                                    class="tab-btn py-2 px-2 rounded-lg text-xs font-semibold text-center cursor-pointer"
                                    :class="portal === 'technician' ? 'tab-btn-active' : ''"
                                    @click="setRole('technician')">
                                {{ __('Technician') }}
                            </button>
                            @endif
                            @if (in_array('staff', $loginTabs, true))
                            <button type="button"
                                    class="tab-btn py-2 px-2 rounded-lg text-xs font-semibold text-center cursor-pointer"
                                    :class="portal === 'staff' ? 'tab-btn-active' : ''"
                                    @click="setRole('staff')">
                                Employee
                            </button>
                            @endif
                        </div>
                    </div>
                    @endif

                    @if (in_array('technician', $loginTabs, true))
                    {{-- English / Tamil for the technician sign-in (and, once signed in, the technician pages) --}}
                    <div x-show="portal === 'technician'" class="flex items-center justify-between gap-3 mb-5">
                        <span class="fp-label text-xs font-semibold">{{ __('Language') }}</span>
                        <x-language-switch portal="technician" />
                    </div>
                    @endif

                    <!-- Google OAuth -->
                    <div class="anim anim-d2">
                        <a href="{{ route('auth.google', ['portal' => $portal === 'technician' ? 'field' : 'staff', 'mode' => 'login']) }}"
                           class="google-btn w-full flex items-center justify-center gap-2.5 py-2.5 px-4 rounded-lg text-sm font-medium cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                            </svg>
                            <span>{{ __('Continue with Google Workspace') }}</span>
                        </a>
                    </div>

                    <!-- Divider -->
                    <div class="relative flex items-center my-6 anim anim-d2">
                        <div class="flex-1 border-t divider-line"></div>
                        <span class="divider-text px-4 text-[11px] font-medium uppercase tracking-widest">{{ __('or') }}</span>
                        <div class="flex-1 border-t divider-line"></div>
                    </div>

                    <!-- Login Form -->
                    <form id="loginForm" method="POST" action="{{ $signInAction }}" class="space-y-4 anim anim-d3">
                        @csrf
                        <div>
                            <label for="email" class="fp-label block text-xs font-semibold mb-1.5">{{ __('Email Address') }}</label>
                            <input id="email" type="email" name="email" 
                                   value="{{ old('email') }}"
                                   onblur="this.value = this.value.trim()"
                                   required autofocus autocomplete="username" 
                                   placeholder="you@company.com" 
                                   class="login-input w-full px-4 py-2.5 text-sm rounded-lg">
                        </div>
                        <div>
                            <label for="password" class="fp-label block text-xs font-semibold mb-1.5">{{ __('Password') }}</label>
                            <div class="relative flex items-center">
                                <input id="password" :type="showPassword ? 'text' : 'password'" name="password" 
                                       required autocomplete="current-password"
                                       placeholder="••••••••" 
                                       class="login-input w-full px-4 py-2.5 text-sm rounded-lg pr-11">
                                <button aria-label="{{ __('Toggle password visibility') }}" type="button" @click="showPassword = !showPassword" 
                                        tabindex="-1"
                                        class="pwd-toggle absolute right-2.5 p-1.5 rounded-md cursor-pointer flex items-center justify-center focus:outline-none"
                                        :title="showPassword ? {{ Js::from(__('Hide password')) }} : {{ Js::from(__('Show password')) }}">
                                    <svg x-show="!showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <label for="remember_me" class="flex items-center gap-2 cursor-pointer select-none">
                                <input id="remember_me" type="checkbox" name="remember" 
                                       class="w-3.5 h-3.5 rounded border-slate-300 dark:border-slate-600 focus:ring-0 focus:ring-offset-0 cursor-pointer"
                                       style="accent-color: #1766cf;">
                                <span class="chk-label text-xs">{{ __('Remember me') }}</span>
                            </label>
                            <a href="{{ route('password.request') }}" class="forgot-link text-xs font-semibold transition-colors" style="color: #1766cf !important;">
                                {{ __('Forgot password?') }}
                            </a>
                        </div>
                        <div class="pt-1">
                            <button type="submit" class="btn-primary-login w-full py-2.5 text-sm rounded-lg flex items-center justify-center gap-2 cursor-pointer" style="background: #1766cf !important; background-color: #1766cf !important; border-color: #1252a8 !important; color: #ffffff !important;">
                                <span>{{ __('Sign in to Operations ERP') }}</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                            </button>
                        </div>
                    </form>

                    <!-- Separate App Install Trigger (PIT ADMIN on /login, PIT FIELD on /field/login) -->
                    <div x-data="{ pwa: window.crmPwa || { isStandalone: false, canInstall: false } }"
                         x-init="window.addEventListener('crm:pwa-state', e => { pwa = e.detail; })"
                         x-show="!pwa.isStandalone"
                         x-cloak
                         class="mt-4 text-center anim anim-d4">
                        <button type="button"
                                id="login-install-app-btn"
                                @click="window.crmPwa?.install()"
                                class="w-full py-2 px-3 rounded-lg border border-blue-200 dark:border-blue-800/70 bg-blue-50/70 dark:bg-blue-950/30 hover:bg-blue-100/80 dark:hover:bg-blue-900/50 text-xs font-semibold text-[#1766cf] dark:text-blue-300 inline-flex items-center justify-center gap-2 transition cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V3"/>
                            </svg>
                            <span>{{ __('Install :app App', ['app' => $pwaAppTitle]) }}</span>
                        </button>
                    </div>

                    <!-- Return to Front View Webpage -->
                    <div class="mt-6 pt-4 border-t divider-line text-center anim anim-d4">
                        <a href="{{ $homeUrl }}"
                           id="login-frontview-link"
                           class="frontview-link inline-flex items-center justify-center gap-1.5 text-xs transition-colors"
                           title="{{ __('Return to Front View Webpage') }}">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            <span>{{ __('Return to Front View Webpage') }}</span>
                        </a>
                    </div>

                </div>
            </div>

            <!-- Footer -->
            <div class="px-6 sm:px-8 lg:px-10 xl:px-12 pb-6 text-center">
                <p class="fp-footer text-[11px]">
                    &copy; {{ date('Y') }} Precision IT Systems. All rights reserved.
                </p>
            </div>
        </div>

    </div>

    {{-- Progressive Web App (PWA) Offline & Install Handler --}}
    <x-pwa-installer />

</body>
</html>
