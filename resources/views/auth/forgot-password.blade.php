@php
    // Same starting theme as the sign-in page, so this page does not flash white for a dark-mode user
    $cookieMode = request()->cookie('crm_mode');
    $isDarkServer = ($cookieMode === 'night' || $cookieMode === 'dark' || $cookieMode === null);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-white {{ $isDarkServer ? 'dark' : '' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Reset Password - {{ request()->getPort() == 8001 ? 'Precision IT Systems ERP Operations' : 'Precision IT Systems Customer Portal' }}</title>

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v={{ filemtime(public_path('favicon.png')) }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192x192.png') }}">
    <link rel="manifest" href="{{ url('/manifest.json') }}">
    <meta name="theme-color" content="#1766cf">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PrecisionField">

    <style>
        :root {
            --crm-accent: #2563eb !important;
            --crm-accent-hover: #1d4ed8 !important;
            --brand-blue: #2563eb !important;
            --brand-blue-hover: #1d4ed8 !important;
        }
        * { box-shadow: none !important; }

        /* Left panel matches hero navy (#121e3c) across all themes & user portals */
        .forgot-left-panel {
            background: #121e3c !important;
            background-color: #121e3c !important;
            color: #f8fafc !important;
            --link-color: #60a5fa !important;
            --link-hover: #93c5fd !important;
        }
        .forgot-left-panel .forgot-brand-badge {
            background-color: rgba(255, 255, 255, 0.08) !important;
            border: 1px solid rgba(255, 255, 255, 0.16) !important;
            color: #e2e8f0 !important;
        }
        .forgot-left-panel a.forgot-back-link {
            color: #cbd5e1 !important;
            text-decoration: none !important;
        }
        .forgot-left-panel a.forgot-back-link:hover {
            color: #ffffff !important;
            text-decoration: underline !important;
        }
        .forgot-left-panel .forgot-heading { color: #ffffff !important; }
        .forgot-left-panel .forgot-subtext { color: #cbd5e1 !important; }
        .forgot-left-panel .forgot-label { color: #e2e8f0 !important; }
        .forgot-left-panel .forgot-muted { color: #cbd5e1 !important; }
        .forgot-left-panel .forgot-footer { color: #94a3b8 !important; }
        .forgot-left-panel .forgot-input {
            background: #192647 !important;
            background-color: #192647 !important;
            border: 1.5px solid #2c3e66 !important;
            color: #ffffff !important;
        }
        .forgot-left-panel .forgot-input::placeholder { color: #94a3b8 !important; }
        .forgot-left-panel .forgot-input:focus {
            background: #1e2d52 !important;
            background-color: #1e2d52 !important;
            border-color: #3b82f6 !important;
        }
        .forgot-left-panel input:-webkit-autofill,
        .forgot-left-panel input:-webkit-autofill:hover,
        .forgot-left-panel input:-webkit-autofill:focus {
            -webkit-text-fill-color: #ffffff !important;
            -webkit-box-shadow: 0 0 0 1000px #192647 inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        .forgot-left-panel .forgot-alert-success {
            background: rgba(22, 101, 52, 0.35) !important;
            border: 1px solid rgba(74, 222, 128, 0.35) !important;
            color: #bbf7d0 !important;
        }
        .forgot-left-panel .forgot-alert-error {
            background: rgba(153, 27, 27, 0.35) !important;
            border: 1px solid rgba(248, 113, 113, 0.35) !important;
            color: #fecaca !important;
        }
    </style>

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <x-crm-theme-init />
</head>

<body class="h-full antialiased font-sans text-slate-800 bg-white">

    <div class="min-h-full flex flex-col lg:flex-row">

        {{-- LEFT COLUMN: CLEAN FORM --}}
        <div id="forgot-left-panel" class="forgot-left-panel w-full lg:w-1/2 flex flex-col justify-between p-6 sm:p-8 lg:p-10 xl:p-12 min-h-screen lg:min-h-full">
            
            {{-- Brand Logo Header --}}
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4 lg:mb-6">
                <a href="{{ request()->getPort() == 8001 ? route('login') : route('home') }}" id="forgot-brand-link" class="flex items-center gap-3 sm:gap-4 group text-white" title="Precision IT Systems Operations ERP">
                    <img src="{{ asset('logo-dark.png') }}?v={{ filemtime(public_path('logo-dark.png')) }}"
                         id="forgot-brand-logo"
                         alt="Precision IT Systems"
                         width="224"
                         height="56"
                         class="h-11 sm:h-12 xl:h-14 w-auto max-w-[220px] sm:max-w-[260px] xl:max-w-[280px] shrink-0 object-contain group-hover:scale-105 transition-transform duration-200">
                    <span id="forgot-brand-badge" class="forgot-brand-badge inline-flex items-center px-3 py-1 rounded text-[11px] font-bold uppercase tracking-wider shrink-0 whitespace-nowrap">Operations ERP</span>
                </a>

                <a href="{{ route('login') }}" id="forgot-back-to-login" class="forgot-back-link text-slate-300 text-xs font-medium shrink-0 whitespace-nowrap">
                    ← Back to Sign In
                </a>
            </div>

            {{-- Main Form Container --}}
            <div class="max-w-md w-full mx-auto my-auto py-4">
                
                <h1 class="forgot-heading text-2xl font-bold text-white tracking-tight mb-1">
                    Forgot Password
                </h1>
                <p class="forgot-subtext text-xs text-slate-300 mb-5 leading-relaxed">
                    Enter your registered email address and we will email you a password reset link.
                </p>

                <!-- Session Status Notification -->
                @if (session('status'))
                    <div class="forgot-alert-success mb-4 p-3 rounded-[4px] bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
                        {{ session('status') }}
                    </div>
                @endif

                <!-- Validation Errors -->
                @if ($errors->any())
                    <div class="forgot-alert-error mb-4 p-3 rounded-[4px] bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <!-- Password Reset Form -->
                <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                    @csrf

                    <!-- Email Address -->
                    <div>
                        <label for="email" class="forgot-label block text-sm font-medium text-slate-200 mb-1">Email Address</label>
                        <input id="email" type="email" name="email" 
                               value="{{ old('email') }}" 
                               required autofocus autocomplete="username" 
                               placeholder="name@example.com" 
                               class="forgot-input w-full px-3 py-2 text-sm rounded-[4px] border border-slate-600 focus:outline-none focus:border-blue-500 text-white placeholder-slate-400 bg-[#192647]">
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-2 flex justify-end">
                        <button type="submit" 
                                class="btn-md w-full sm:w-auto px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm rounded-[4px] transition-colors cursor-pointer">
                            <span>Email Password Reset Link</span>
                        </button>
                    </div>
                </form>

                <!-- Return to Login Link -->
                <div class="forgot-muted text-center mt-5 text-xs text-slate-300">
                    <span>Remember your credentials? </span>
                    <a href="{{ route('login') }}" id="forgot-login-now-link" class="text-blue-400 font-bold hover:underline">Log in now</a>
                </div>

            </div>

            {{-- Left Footer Copyright --}}
            <div class="forgot-footer text-xs text-slate-400 text-center lg:text-left mt-6">
                &copy; {{ date('Y') }} Precision IT Systems. All rights reserved.
            </div>
        </div>

        {{-- RIGHT COLUMN: CLEAN SLATE WORKSPACE CARD --}}
        <div class="hidden lg:flex w-1/2 bg-slate-50 p-8 lg:p-10 xl:p-12 flex-col justify-between relative border-l border-slate-200 min-h-screen lg:min-h-full">
            
            {{-- Top Right Academy Card --}}
            <div class="self-end max-w-sm text-right space-y-1.5">
                <div class="text-slate-900 font-bold text-sm">
                    {{ request()->getPort() == 8001 ? 'Operations Academy' : 'Customer Academy' }}
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">
                    @if(request()->getPort() == 8001)
                        Telemetry and diagnostic resources for field technicians and dispatch operators.
                    @else
                        Guides and tools to manage your surveillance system and service requests.
                    @endif
                </p>
                <div>
                    <a href="https://wa.me/919677257774" target="_blank"
                       class="inline-block px-3 py-1 rounded-[4px] border border-slate-300 hover:bg-white text-xs font-semibold text-slate-700 transition-colors">
                        Academy Support
                    </a>
                </div>
            </div>

            {{-- Center Illustration Container --}}
            <div class="my-auto py-3 flex flex-col items-center justify-center w-full">
                <div class="w-full max-w-xl xl:max-w-2xl rounded-[4px] border border-slate-300 bg-white p-2">
                    @if(request()->getPort() == 8001)
                        <img src="{{ asset('images/staff_erp_illustration.jpg') }}" 
                             alt="Precision IT CCTV Enterprise ERP Operations"
                             class="w-full h-auto object-contain rounded-[4px] block select-none">
                    @else
                        <img src="{{ asset('images/customer_login_illustration.jpg') }}" 
                             alt="Precision IT 24/7 Customer Support & Help Desk"
                             class="w-full h-auto max-h-[480px] object-contain mx-auto rounded-[4px] block select-none">
                    @endif
                </div>

                <!-- Status Ribbon Below -->
                <div class="w-full max-w-xl xl:max-w-2xl flex items-center justify-between mt-3 px-1 text-xs text-slate-600">
                    <div class="font-medium">
                        Secure Password Recovery • Encrypted Token
                    </div>

                    <div class="font-bold text-blue-600">
                        Auth Shield Active
                    </div>
                </div>
            </div>

            {{-- Bottom Right Tagline --}}
            <div class="flex items-center justify-between text-xs text-slate-500 pt-4">
                <span>Enterprise Security Operations</span>
                <span class="font-mono text-xs">Role-based secure access</span>
            </div>

        </div>

    </div>

</body>
</html>
