@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-extrabold text-slate-900">Keranjang</h1>
    @if ($items->isEmpty())
        <div class="mt-6 rounded-2xl border border-dashed border-slate-300 p-10 text-center">
            <x-icon name="cart" class="mx-auto size-10 text-slate-300" />
            <p class="mt-3 font-semibold text-slate-700">Keranjang masih kosong</p>
            <a href="{{ route('peta') }}" class="mt-4 inline-block rounded-full bg-purple-900 px-6 py-2.5 text-sm font-bold text-white">Cari Usaha</a>
        </div>
    @else
        <p class="mt-1 text-sm text-slate-500">Dari @if ($usaha?->status_verifikasi === 'approved')<a href="{{ $usaha->url() }}" class="font-semibold text-purple-900 hover:underline">{{ $usaha->nama_usaha }}</a>@else<b>{{ $usaha?->nama_usaha ?? 'usaha yang sudah tidak tersedia' }}</b>@endif</p>
        <x-form.error name="jumlah" />
        <div class="mt-6 grid gap-6 lg:grid-cols-3">
            <ul class="space-y-3 lg:col-span-2">
                @foreach ($items as $i)
                    @php $masalah = $i->masalah(); @endphp
                    <li @class(['flex gap-4 rounded-2xl border bg-white p-4', 'border-red-300 bg-red-50/40' => $masalah, 'border-slate-200' => ! $masalah])>
                        <x-foto-produk :produk="$i->product" class="size-20 shrink-0 rounded-xl" />
                        <div class="min-w-0 flex-1">
                            <p class="break-words text-sm font-bold text-slate-900">@if ($i->product->bisaDibuka())<a href="{{ $i->product->url() }}" class="hover:underline">{{ $i->product->nama_produk }}</a>@else{{ $i->product->nama_produk }}@endif</p>
                            <p class="text-xs text-slate-500">{{ \App\Support\Rupiah::format($i->product->harga) }} per barang</p>
                            @if ($masalah)<p class="mt-1 flex items-start gap-1 text-xs font-semibold text-red-700"><x-icon name="alert" class="size-4 shrink-0" /> {{ $masalah }}</p>@endif
                            <div class="mt-3 flex flex-wrap items-center gap-3">
                                <form method="POST" action="{{ route('keranjang.ubah', $i) }}" class="flex items-center gap-2">
                                    @csrf @method('PATCH')
                                    <input type="number" name="jumlah" value="{{ $i->jumlah }}" min="1" max="{{ max(1, $i->product->stock) }}" step="1" required aria-label="Jumlah {{ $i->product->nama_produk }}" class="w-20 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-center text-sm">
                                    <button class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Ubah</button>
                                </form>
                                <form method="POST" action="{{ route('keranjang.hapus', $i) }}">@csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-red-600 hover:underline">Hapus</button></form>
                                <span class="ml-auto text-sm font-bold text-slate-900">{{ \App\Support\Rupiah::format($i->subtotal()) }}</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-5">
                <div class="flex justify-between text-sm"><span class="text-slate-500">Subtotal</span><b class="text-slate-900">{{ \App\Support\Rupiah::format($subtotal) }}</b></div>
                <p class="mt-1 text-xs text-slate-500">Voucher bisa dipakai di halaman checkout.</p>
                @if ($penghalang)
                    <p class="mt-4 rounded-xl bg-red-50 p-3 text-xs font-medium text-red-700">{{ $penghalang }}</p>
                    <span class="mt-3 block cursor-not-allowed rounded-full bg-slate-200 px-5 py-2.5 text-center text-sm font-bold text-slate-500">Checkout</span>
                @else
                    <a href="{{ route('checkout') }}" class="mt-4 block rounded-full bg-purple-900 px-5 py-2.5 text-center text-sm font-bold text-white hover:bg-purple-800">Checkout</a>
                @endif
                <form method="POST" action="{{ route('keranjang.kosongkan') }}" onsubmit="return confirm('Kosongkan keranjang?')" class="mt-3 text-center">@csrf @method('DELETE')
                    <button class="text-xs font-semibold text-slate-500 hover:text-red-600">Kosongkan keranjang</button></form>
            </aside>
        </div>
    @endif
</div>
@endsection
