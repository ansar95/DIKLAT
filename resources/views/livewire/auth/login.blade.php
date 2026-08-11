<div class="landing-auth-shell">
    <div class="landing-bg-base"></div>
    <div class="landing-bg-gradient landing-drift"></div>
    <div class="landing-bg-fade"></div>

    <div class="landing-auth-center landing-fade-up">
        <div class="landing-auth-top landing-auth-top-sm">
            <a href="{{ route('home') }}" class="landing-auth-brand" wire:navigate>
                <span class="landing-mark">RD</span>
                <span>DIKLAT RSUD Daya</span>
            </a>
            <a href="{{ route('register') }}" class="landing-link-muted" wire:navigate>
                Buat Akun
            </a>
        </div>

        <div class="landing-auth-card landing-auth-card-sm">
            <h2>Masuk ke Sistem</h2>
            <p class="landing-auth-desc">
                Gunakan username, NIM, atau email yang terdaftar.
            </p>

            <form wire:submit="login" class="mt-6 space-y-5">
                <x-ui.input
                    label="Username / Email"
                    wire:model="identifier"
                    autocomplete="username"
                    required
                    :error="$errors->first('identifier')"
                />

                <x-ui.input
                    label="Password"
                    type="password"
                    wire:model="password"
                    autocomplete="current-password"
                    required
                    :error="$errors->first('password')"
                />

                <x-ui.checkbox label="Ingat saya" wire:model="remember" />

                <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="login">
                    <span wire:loading.remove wire:target="login">Masuk</span>
                    <span wire:loading wire:target="login">Memproses...</span>
                </x-ui.button>
            </form>

            <div class="landing-auth-footer-links">
                Belum punya akun?
                <a href="{{ route('register') }}" wire:navigate>Buat Akun</a>
            </div>
        </div>

        <p class="landing-auth-back">
            <a href="{{ route('home') }}" wire:navigate>← Kembali ke beranda</a>
        </p>
    </div>
</div>
