{{-- Kata sandi + konfirmasi + indikator kekuatan. Dipakai registrasi alumni & masyarakat. --}}
<div x-data="passwordStrength" class="grid gap-5 md:grid-cols-2">
    <div>
        <label for="password" class="mb-2 block text-sm font-semibold text-slate-800">Kata Sandi <span class="text-red-600">*</span></label>
        <div class="relative">
            <x-icon name="lock" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
            <input id="password" name="password" x-model="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="new-password"
                   placeholder="8–64 karakter"
                   @class([
                       'w-full rounded-xl border bg-slate-100 py-3.5 pl-12 pr-12 text-[15px] text-slate-900 placeholder:text-slate-500 transition focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100 focus:border-purple-400',
                       'border-red-300' => $errors->has('password'),
                       'border-transparent' => ! $errors->has('password'),
                   ])>
            <button type="button" @click="show = !show" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700" aria-label="Tampilkan kata sandi">
                <x-icon name="eye" class="size-5" x-show="!show" />
                <x-icon name="eye-off" class="size-5" x-show="show" x-cloak />
            </button>
        </div>
        <div class="mt-2.5">
            <div class="flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Kekuatan Kata Sandi:</span>
                <span class="font-semibold" :class="labelClass" x-text="label"></span>
            </div>
            <div class="mt-1.5 grid grid-cols-4 gap-1.5">
                @for ($i = 1; $i <= 4; $i++)
                    <span class="h-1.5 rounded-full transition-colors" :class="barClass({{ $i }})"></span>
                @endfor
            </div>
        </div>
        <p class="mt-2 text-xs text-slate-500">8–64 karakter, memuat huruf besar, huruf kecil, angka, dan karakter khusus (misalnya @, #, $, !). Kata sandi disimpan dalam bentuk hash.</p>
        <x-form.error name="password" />
    </div>

    <div>
        <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-800">Konfirmasi Kata Sandi <span class="text-red-600">*</span></label>
        <div class="relative">
            <x-icon name="history" class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-slate-500" />
            <input id="password_confirmation" name="password_confirmation" x-model="confirm" :type="showConfirm ? 'text' : 'password'" type="password" required autocomplete="new-password"
                   placeholder="Ulangi kata sandi"
                   class="w-full rounded-xl border border-transparent bg-slate-100 py-3.5 pl-12 pr-12 text-[15px] text-slate-900 placeholder:text-slate-500 transition focus:border-purple-400 focus:bg-white focus:outline-none focus:ring-4 focus:ring-purple-100">
            <button type="button" @click="showConfirm = !showConfirm" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-500 hover:text-slate-700" aria-label="Tampilkan konfirmasi">
                <x-icon name="eye" class="size-5" x-show="!showConfirm" />
                <x-icon name="eye-off" class="size-5" x-show="showConfirm" x-cloak />
            </button>
        </div>
        <p x-show="matches" x-cloak class="mt-2.5 flex items-center gap-1 text-xs font-medium text-emerald-700">
            <x-icon name="circle-check" class="size-3.5" /> Kata sandi cocok dan terverifikasi
        </p>
        <p x-show="mismatch" x-cloak class="mt-2.5 flex items-center gap-1 text-xs font-medium text-red-600">
            <x-icon name="info" class="size-3.5" /> Kata sandi belum cocok
        </p>
    </div>
</div>
