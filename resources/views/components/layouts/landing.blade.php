<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('diklat.name') }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        :root {
            --landing-primary: #6E0323;
            --landing-secondary: #14B8B1;
        }

        body.landing-body {
            margin: 0;
            min-height: 100%;
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            color: #ffffff;
            background: #3a0213;
            -webkit-font-smoothing: antialiased;
        }

        @keyframes landing-fade-up {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes landing-drift {
            0%, 100% { transform: translate3d(0, 0, 0) scale(1); }
            50% { transform: translate3d(2%, -2%, 0) scale(1.04); }
        }

        @keyframes landing-line {
            from { transform: scaleX(0); }
            to { transform: scaleX(1); }
        }

        .landing-fade-up {
            opacity: 1;
            animation: landing-fade-up 0.8s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        .landing-fade-up-delay-1 { animation-delay: 0.12s; }
        .landing-fade-up-delay-2 { animation-delay: 0.24s; }
        .landing-fade-up-delay-3 { animation-delay: 0.36s; }

        .landing-drift {
            animation: landing-drift 18s ease-in-out infinite;
        }

        .landing-line {
            transform-origin: left center;
            animation: landing-line 0.9s cubic-bezier(0.22, 1, 0.36, 1) 0.2s both;
        }

        .landing-shell {
            position: relative;
            min-height: 100vh;
            overflow: hidden;
        }

        .landing-bg-base {
            position: absolute;
            inset: 0;
            background: #3a0213;
        }

        .landing-bg-gradient {
            position: absolute;
            inset: 0;
            background:
                radial-gradient(ellipse at 20% 20%, rgba(20, 184, 177, 0.35), transparent 45%),
                radial-gradient(ellipse at 80% 10%, rgba(110, 3, 35, 0.9), transparent 50%),
                linear-gradient(145deg, #6E0323 0%, #4a0218 42%, #0f766e 100%);
        }

        .landing-bg-fade {
            position: absolute;
            inset-inline: 0;
            bottom: 0;
            height: 50%;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.4), transparent);
        }

        .landing-content {
            position: relative;
            z-index: 10;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
        }

        .landing-header,
        .landing-main,
        .landing-footer {
            padding-left: 1.5rem;
            padding-right: 1.5rem;
        }

        @media (min-width: 640px) {
            .landing-header,
            .landing-main,
            .landing-footer {
                padding-left: 2.5rem;
                padding-right: 2.5rem;
            }
        }

        @media (min-width: 1024px) {
            .landing-header,
            .landing-main,
            .landing-footer {
                padding-left: 4rem;
                padding-right: 4rem;
            }
        }

        .landing-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-top: 1.25rem;
            padding-bottom: 1.25rem;
        }

        .landing-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .landing-mark {
            display: inline-flex;
            height: 2.75rem;
            width: 2.75rem;
            align-items: center;
            justify-content: center;
            border-radius: 0.75rem;
            background: rgba(255, 255, 255, 0.15);
            font-size: 0.875rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            backdrop-filter: blur(8px);
        }

        .landing-city {
            display: none;
            font-size: 0.875rem;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.9);
        }

        @media (min-width: 640px) {
            .landing-city { display: inline; }
        }

        .landing-link-muted {
            font-size: 0.875rem;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
        }

        .landing-link-muted:hover { color: #ffffff; }

        .landing-link-soft {
            border-radius: 0.75rem;
            border: 1px solid rgba(255, 255, 255, 0.25);
            background: rgba(255, 255, 255, 0.1);
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            color: #ffffff;
            text-decoration: none;
            backdrop-filter: blur(8px);
        }

        .landing-main {
            display: flex;
            flex: 1;
            flex-direction: column;
            justify-content: center;
            padding-top: 2rem;
            padding-bottom: 4rem;
        }

        .landing-inner {
            width: 100%;
            max-width: 48rem;
            margin: 0 auto;
        }

        .landing-eyebrow {
            margin: 0;
            font-size: 0.875rem;
            font-weight: 600;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: #99f6e4;
        }

        .landing-title {
            margin: 1.25rem 0 0;
            font-size: clamp(2.75rem, 8vw, 4.5rem);
            font-weight: 700;
            line-height: 1.05;
            letter-spacing: -0.03em;
        }

        .landing-rule {
            margin-top: 1.5rem;
            height: 0.25rem;
            width: 6rem;
            border-radius: 999px;
            background: var(--landing-secondary);
        }

        .landing-lead {
            margin: 1.5rem 0 0;
            max-width: 36rem;
            font-size: clamp(1.05rem, 2.4vw, 1.25rem);
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.88);
        }

        .landing-actions {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 2.5rem;
        }

        @media (min-width: 640px) {
            .landing-actions {
                flex-direction: row;
                align-items: center;
            }
        }

        .landing-btn-primary,
        .landing-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.75rem;
            padding: 0.9rem 1.75rem;
            font-size: 0.875rem;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.15s ease, transform 0.15s ease;
        }

        .landing-btn-primary {
            background: #ffffff;
            color: var(--landing-primary);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
        }

        .landing-btn-primary:hover { background: #f0fdfa; }

        .landing-btn-secondary {
            border: 1px solid rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
            backdrop-filter: blur(8px);
        }

        .landing-btn-secondary:hover { background: rgba(255, 255, 255, 0.2); }

        .landing-footer {
            padding-top: 1.25rem;
            padding-bottom: 1.25rem;
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.55);
        }

        /* Auth form overlay (register / centered panel) */
        .landing-auth-shell {
            position: relative;
            min-height: 100vh;
            overflow-x: hidden;
            overflow-y: auto;
        }

        .landing-auth-center {
            position: relative;
            z-index: 10;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem 2rem;
        }

        @media (min-width: 640px) {
            .landing-auth-center {
                padding: 2.5rem 1.5rem;
            }
        }

        .landing-auth-top {
            width: 100%;
            max-width: 42rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
        }

        .landing-auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            color: #ffffff;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
        }

        .landing-auth-card {
            width: 100%;
            max-width: 42rem;
            border-radius: 1.25rem;
            border: 1px solid rgba(255, 255, 255, 0.18);
            background: rgba(255, 255, 255, 0.97);
            color: #111827;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
            padding: 1.5rem;
        }

        .landing-auth-card-sm {
            max-width: 28rem;
        }

        .landing-auth-top-sm {
            max-width: 28rem;
        }

        @media (min-width: 640px) {
            .landing-auth-card {
                padding: 2rem;
            }
        }

        .landing-auth-card h2 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            color: #111827;
        }

        .landing-auth-card .landing-auth-desc {
            margin: 0.35rem 0 0;
            font-size: 0.875rem;
            color: #6B7280;
        }

        .landing-auth-footer-links {
            margin-top: 1.25rem;
            text-align: center;
            font-size: 0.875rem;
            color: #6B7280;
        }

        .landing-auth-footer-links a {
            color: var(--landing-primary);
            font-weight: 600;
            text-decoration: none;
        }

        .landing-auth-footer-links a:hover {
            text-decoration: underline;
        }

        .landing-auth-back {
            margin-top: 1.25rem;
            text-align: center;
            font-size: 0.75rem;
        }

        .landing-auth-back a {
            color: rgba(255, 255, 255, 0.75);
            text-decoration: none;
        }

        .landing-auth-back a:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        @media (prefers-reduced-motion: reduce) {
            .landing-fade-up,
            .landing-drift,
            .landing-line {
                animation: none !important;
            }
        }
    </style>
</head>
<body class="landing-body">
    {{ $slot }}
    <x-ui.toast />
    @livewireScripts
</body>
</html>
