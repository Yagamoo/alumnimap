{{-- Kerangka halaman statis. Anak mengisi section 'title', 'ringkas', dan 'isi'; $draf menampilkan tanda draf. --}}
@extends('layouts.app')
@section('content')
<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16">
    @if ($draf ?? false)
        <p class="mb-6 flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900">
            <x-icon name="info" class="mt-0.5 size-4 shrink-0" /> Draf, menunggu persetujuan pengelola
        </p>
    @endif
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">@yield('title')</h1>
    <p class="mt-3 leading-relaxed text-slate-500">@yield('ringkas')</p>
    <div class="mt-10 leading-relaxed text-slate-600 [&_a]:font-semibold [&_a]:text-purple-900 [&_a]:underline [&_a]:underline-offset-2 [&_h2]:mt-10 [&_h2]:scroll-mt-24 [&_h2]:text-xl [&_h2]:font-bold [&_h2]:text-slate-900 [&_li]:mt-2 [&_ol]:mt-3 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:list-disc [&_ul]:pl-5">
        @yield('isi')
    </div>
</article>
@endsection
