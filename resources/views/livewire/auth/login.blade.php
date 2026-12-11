<div class="w-full max-w-[356px]">
    <div class="rounded-2xl border border-[#C3DAEC] bg-[#EDF5FC] p-5 shadow-2xl shadow-[#002248]/30 transition-[border-color,box-shadow] duration-200 hover:border-[#99C1DF] sm:p-6">
        <div class="mb-4 flex flex-col items-start">
            <x-brand-logo variant="navbar" :priority="true" />
            <h1 class="mt-3 text-xl font-semibold tracking-[-0.01em] text-[#0B2239]">SIM Alat CSSD</h1>
            <p class="mt-0.5 text-xs text-[#35506B]">Sistem pelacakan sterilisasi alat medis</p>
        </div>

        <form wire:submit="login" class="space-y-3">
            <div>
                <label for="email" class="mb-1 block text-xs font-medium text-[#1E3A54]">Email</label>
                <input wire:model="email" id="email" name="email" type="email" required autofocus autocomplete="username" spellcheck="false"
                       placeholder="nama@rskemenkes.go.id"
                       class="block min-h-11 w-full rounded-lg border border-[#B6CFE0] bg-white/95 px-3 py-2 text-sm text-[#0D253D] placeholder-[#64829C] transition-[border-color,box-shadow,background-color] duration-150 focus:border-[#0A6C82] focus:bg-white focus:ring-2 focus:ring-[#0A6C82]/25">
                @error('email')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1 block text-xs font-medium text-[#1E3A54]">Kata Sandi</label>
                <input wire:model="password" id="password" name="password" type="password" required autocomplete="current-password"
                       class="block min-h-11 w-full rounded-lg border border-[#B6CFE0] bg-white/95 px-3 py-2 text-sm text-[#0D253D] placeholder-[#64829C] transition-[border-color,box-shadow,background-color] duration-150 focus:border-[#0A6C82] focus:bg-white focus:ring-2 focus:ring-[#0A6C82]/25">
                @error('password')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <label class="inline-flex min-h-11 items-center gap-2 text-xs text-[#284561]">
                <input wire:model="remember" type="checkbox"
                       class="h-4 w-4 rounded border-[#9CBBD2] text-[#0A6C82] focus:ring-[#0A6C82]">
                <span>Ingat saya di perangkat ini</span>
            </label>

            <button type="submit"
                    class="btn-primary w-full"
                    wire:loading.attr="disabled"
                    wire:target="login">
                <span wire:loading.remove wire:target="login">Masuk</span>
                <span wire:loading wire:target="login">Memeriksa akun…</span>
            </button>
        </form>

        <p class="mt-4 border-t border-[#CBE0EE] pt-3 text-xs leading-relaxed text-[#3B556E]">
            Akun dibuat oleh Admin. Hubungi Admin RS Kemenkes Surabaya bila belum memiliki akses.
        </p>
    </div>
</div>
