<div class="landing-shell">
    <div class="landing-bg-base"></div>
    <div class="landing-bg-gradient landing-drift"></div>
    <div class="landing-bg-fade"></div>

    <div class="landing-content">
        <header class="landing-header">
            <div class="landing-brand landing-fade-up">
                <span class="landing-mark">RD</span>
                <span class="landing-city">{{ config('diklat.institution.city') }}</span>
            </div>

            @auth
                <a href="{{ route('dashboard') }}" class="landing-link-soft landing-fade-up" wire:navigate>
                    Buka Dashboard
                </a>
            @else
                <a href="{{ route('login') }}" class="landing-link-muted landing-fade-up" wire:navigate>
                    Sudah punya akun?
                </a>
            @endauth
        </header>

        <main class="landing-main">
            <div class="landing-inner">
                <p class="landing-eyebrow landing-fade-up">
                    {{ config('diklat.institution.unit') }}
                </p>

                <h1 class="landing-title landing-fade-up landing-fade-up-delay-1">
                    DIKLAT<br>
                    RSUD Daya
                </h1>

                <div class="landing-rule landing-line"></div>

                <p class="landing-lead landing-fade-up landing-fade-up-delay-2">
                    Portal izin penelitian dan pengambilan data — akses layanan digital Bidang Pendidikan dan Pelatihan.
                </p>

                <div class="landing-actions landing-fade-up landing-fade-up-delay-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="landing-btn-primary" wire:navigate>
                            Masuk ke Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="landing-btn-primary" wire:navigate>
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="landing-btn-secondary" wire:navigate>
                            Buat Akun
                        </a>
                    @endauth
                </div>
            </div>
        </main>

        <footer class="landing-footer">
            &copy; {{ date('Y') }} {{ config('diklat.institution.name') }} · {{ config('diklat.institution.city') }}
        </footer>
    </div>
</div>
