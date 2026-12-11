<div class="w-full max-w-md">
    <div class="glass-solid animate-rise-in rounded-2xl border border-white/60 p-6 shadow-lift sm:p-8">
        {{-- Logo & judul di dalam kartu: kontras tetap terjaga di atas bagian foto mana pun. --}}
        <div class="mb-6 text-center">
            <img src="{{ asset('images/kemenkes-logo.png') }}" alt="RS Kemenkes Surabaya" class="mx-auto mb-4 h-12 w-auto">
            <h1 class="text-heading-lg font-bold text-slate-900">SIM Alat CSSD</h1>
            <p class="text-sm text-slate-600">RS Kemenkes Surabaya</p>
        </div>

        <form wire:submit="login" class="space-y-4">
            <div>
                <label for="email" class="field-label">Email</label>
                <input wire:model="email" id="email" type="email" required autofocus autocomplete="username"
                       class="field-input">
                @error('email')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="field-label">Kata Sandi</label>
                <input wire:model="password" id="password" type="password" required autocomplete="current-password"
                       class="field-input">
                @error('password')
                    <p class="field-error">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input wire:model="remember" type="checkbox"
                       class="rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                Ingat saya di perangkat ini
            </label>

            <button type="submit"
                    class="btn-primary w-full"
                    wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Masuk</span>
                <span wire:loading wire:target="login">Memproses…</span>
            </button>
        </form>

        <p class="mt-5 text-center text-xs text-slate-500">
            Akun dibuat oleh Admin. Hubungi Admin bila belum punya akses.
        </p>
    </div>
</div>
