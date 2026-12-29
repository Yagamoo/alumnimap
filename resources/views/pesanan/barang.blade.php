{{-- Daftar barang dan total. Butuh: $pesanan dengan items.product dan promoVoucher. --}}
<section class="rounded-2xl border border-slate-200 bg-white p-5">
    <h2 class="mb-3 font-bold text-slate-900">Barang</h2>
    <ul class="divide-y divide-slate-100 text-sm">
        @foreach ($pesanan->items as $i)
            <li class="flex justify-between gap-3 py-2.5"><span class="min-w-0"><span class="block break-words font-semibold text-slate-900">@if ($i->product?->bisaDibuka())<a href="{{ $i->product->url() }}" class="hover:underline">{{ $i->nama_produk }}</a>@else{{ $i->nama_produk }}@endif</span><span class="text-xs text-slate-500">{{ $i->jumlah }} × {{ \App\Support\Rupiah::format($i->harga_satuan) }}</span></span><span class="shrink-0 font-semibold">{{ \App\Support\Rupiah::format($i->subtotal) }}</span></li>
        @endforeach
    </ul>
    <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-sm">
        <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd>{{ \App\Support\Rupiah::format($pesanan->total_harga) }}</dd></div>
        @if ((int) $pesanan->diskon_nominal)<div class="flex justify-between gap-3 text-emerald-700"><dt class="min-w-0 break-words">Diskon{{ $pesanan->promoVoucher ? " ({$pesanan->promoVoucher->kode_promo})" : '' }}</dt><dd class="shrink-0">-{{ \App\Support\Rupiah::format($pesanan->diskon_nominal) }}</dd></div>@endif
        <div class="flex justify-between text-base font-extrabold text-slate-900"><dt>Total</dt><dd>{{ \App\Support\Rupiah::format($pesanan->total_bayar) }}</dd></div>
    </dl>
</section>
