@php
    $profil = $user->alumniProfile;
    $nama = $user->display_name;
    $terkunci = $user->role === 'alumni' && $user->status_akun !== 'active';
    $ditolak = $profil && $profil->status_verifikasi === 'rejected';
@endphp
<x-layouts.app title="Dashboard" aktif="dashboard">
<section class="mx-auto max-w-4xl px-5 py-14 sm:px-8">
    @if (session('status'))
        <div class="mb-6 flex gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
            <x-icon name="check-circle" class="mt-0.5 size-5 shrink-0" /> {{ session('status') }}
        </div>
    @endif

    <div class="card p-8 sm:p-10">
        <p class="text-sm font-semibold text-brand">{{ ucfirst($user->role) }}</p>
        <h1 class="mt-1 text-3xl font-extrabold tracking-tight">Halo, {{ $nama }}</h1>
        <p class="mt-1 text-sm text-neutral-500">{{ $user->email }}</p>

        @if ($terkunci && ! $ditolak)
            <div class="mt-8 flex gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <x-icon name="clock" class="mt-0.5 size-6 shrink-0 text-amber-600" />
                <div>
                    <h2 class="font-bold text-amber-900">Menunggu verifikasi ijazah</h2>
                    <p class="mt-1 text-sm leading-relaxed text-amber-800">Tim DAK AMIKOM memeriksa berkas Anda maksimal 1×24 jam kerja. Selama menunggu, Anda sudah bisa menjelajahi direktori, tetapi fitur pendaftaran dan pengelolaan usaha masih terkunci.</p>
                </div>
            </div>
        @elseif ($ditolak)
            <div class="mt-8 flex gap-4 rounded-2xl border border-red-200 bg-red-50 p-5">
                <x-icon name="alert" class="mt-0.5 size-6 shrink-0 text-red-600" />
                <div>
                    <h2 class="font-bold text-red-900">Verifikasi ditolak</h2>
                    <p class="mt-1 text-sm leading-relaxed text-red-800">{{ $profil->alasan_penolakan ?: 'Berkas ijazah belum dapat diverifikasi. Silakan hubungi tim DAK untuk bantuan.' }}</p>
                </div>
            </div>
        @else
            <div class="mt-8 flex gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-5">
                <x-icon name="shield-check" class="mt-0.5 size-6 shrink-0 text-emerald-600" />
                <div>
                    <h2 class="font-bold text-emerald-900">Akun aktif</h2>
                    <p class="mt-1 text-sm leading-relaxed text-emerald-800">Seluruh fitur yang tersedia untuk peran Anda sudah dapat digunakan.</p>
                </div>
            </div>
        @endif

        <div class="mt-8 flex flex-wrap gap-3">
            <a href="{{ route('peta') }}" class="btn-primary"><x-icon name="pin" class="size-4" /> Jelajahi Peta Usaha</a>
            <a href="{{ route('beranda') }}" class="btn-soft">Kembali ke Beranda</a>
        </div>
    </div>
</section>
</x-layouts.app>
