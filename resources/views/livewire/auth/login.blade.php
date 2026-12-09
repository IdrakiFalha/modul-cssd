<div class="w-full max-w-md">
    <div class="mb-6 flex flex-col items-center text-center">
        <x-brand-logo variant="login" :priority="true" />
        <h1 class="mt-4 text-2xl font-medium tracking-[-0.01em] text-ink-primary">SIM Alat CSSD</h1>
        <p class="mt-1 text-sm text-ink-secondary">Sistem pelacakan sterilisasi alat medis</p>
    </div>

    <div class="card p-6 sm:p-7">
        <form wire:submit="login" class="space-y-4">
            <div>
                <label for="email" class="field-label">Email</label>
                <input wire:model="email" id="email" type="email" required autofocus autocomplete="username"
                       placeholder="nama@rskemenkes.go.id"
                       class="field-input">
                @error('email')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="field-label">Kata Sandi</label>
                <input wire:model="password" id="password" type="password" required autocomplete="current-password"
                       class="field-input">
                @error('password')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex min-h-11 items-center gap-2.5 text-sm text-ink-secondary">
                <input wire:model="remember" type="checkbox"
                       class="h-4 w-4 rounded border-border-control text-brand focus:ring-brand">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit"
                    class="btn-primary w-full"
                    wire:loading.attr="disabled"
                    wire:target="login">
                <span wire:loading.remove wire:target="login">Masuk</span>
                <span wire:loading wire:target="login">Memeriksa akun...</span>
            </button>
        </form>
    </div>

    <p class="mt-4 text-center text-xs text-ink-muted">
        Akun dibuat oleh Admin. Hubungi Admin RS Kemenkes Surabaya bila belum memiliki akses.
    </p>
</div>
