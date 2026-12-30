<?php

namespace App\Support;

use App\Exceptions\CheckoutGagal;
use App\Models\Business;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\PromoVoucher;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Perhitungan dan pembuatan pesanan. Tidak ada angka dari browser yang dipakai. */
class Checkout
{
    public const JAM_BAYAR = 24;

    /** Nilai bulat terbesar yang muat di kolom decimal(12,2) pada tabel orders. */
    public const MAKS_TOTAL = 9_999_999_999;

    /** @return Collection<int, CartItem> */
    public static function isi(User $user): Collection
    {
        return CartItem::with(['product.fotoProducts', 'product.business.alumniProfile.user'])
            ->where('user_id', $user->id)->orderBy('id')->get();
    }

    /** Alasan keranjang belum bisa di-checkout, atau null jika bisa. */
    public static function penghalang(Collection $items): ?string
    {
        return match (true) {
            $items->isEmpty() => 'Keranjang masih kosong.',
            $items->contains(fn (CartItem $i) => $i->masalah() !== null) => 'Ada barang yang bermasalah. Perbaiki jumlahnya atau hapus dari keranjang untuk melanjutkan.',
            $items->sum->subtotal() > self::MAKS_TOTAL => 'Total belanja melebihi batas '.Rupiah::format(self::MAKS_TOTAL).' per pesanan. Kurangi jumlah barang.',
            default => null,
        };
    }

    /**
     * @param  Collection<int, CartItem>  $items  tidak kosong
     * @return array{subtotal: int, diskon: int, total: int, voucher: ?PromoVoucher, galat_voucher: ?string, sidik: string}
     */
    public static function ringkasan(Collection $items, ?string $kode): array
    {
        $subtotal = $items->sum->subtotal();
        $voucher = $galat = null;
        $diskon = 0;

        if ($kode = self::rapikanKode($kode)) {
            $voucher = PromoVoucher::where('kode_promo', $kode)->first();
            $galat = $voucher ? $voucher->alasanDitolak($items->first()->product->business_id, $subtotal) : 'Kode voucher tidak ditemukan.';
            $galat === null ? $diskon = $voucher->diskon($subtotal) : $voucher = null;
        }

        $total = $subtotal - $diskon;
        $rincian = $items->sortBy('product_id')->map(fn (CartItem $i) => [$i->product_id, $i->jumlah, (int) $i->product->harga])->values();

        return [
            'subtotal' => $subtotal, 'diskon' => $diskon, 'total' => $total, 'voucher' => $voucher, 'galat_voucher' => $galat,
            // Sidik jari dari yang dilihat pembeli. Berbeda berarti pembeli harus mengonfirmasi lagi.
            'sidik' => hash('sha256', json_encode([$rincian, $voucher?->id, $diskon, $total])),
        ];
    }

    /**
     * Buat pesanan, kurangi stok, dan kosongkan keranjang dalam satu transaksi.
     *
     * Semua baris dikunci lebih dulu, baru ada pembacaan biasa. Di MySQL (REPEATABLE READ) pembacaan biasa
     * pertama menetapkan gambaran data untuk seluruh transaksi, jadi jika dilakukan sebelum menunggu kunci,
     * hitungan kuota voucher bisa basi.
     *
     * @param  array  $data  hasil validasi CheckoutRequest
     *
     * @throws CheckoutGagal
     */
    public static function buat(User $user, array $data): Order
    {
        return DB::transaction(function () use ($user, $data) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $items = CartItem::where('user_id', $user->id)->orderBy('product_id')->lockForUpdate()->get();
            $produk = Product::withTrashed()->whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            Business::withTrashed()->whereIn('id', $produk->pluck('business_id')->unique())->orderBy('id')->sharedLock()->get();
            if ($kode = self::rapikanKode($data['kode_promo'] ?? null)) {
                PromoVoucher::where('kode_promo', $kode)->lockForUpdate()->first();
            }

            if ($lama = Order::where('user_id', $user->id)->where('kunci_checkout', $data['kunci'])->first()) {
                return $lama; // tombol ditekan dua kali
            }

            $items->each(fn (CartItem $i) => $i->setRelation('product', $produk[$i->product_id]));
            if ($penghalang = self::penghalang($items)) {
                throw new CheckoutGagal('keranjang', $penghalang);
            }

            $ringkasan = self::ringkasan($items, $kode);
            if ($ringkasan['galat_voucher']) {
                throw new CheckoutGagal('voucher', $ringkasan['galat_voucher']);
            }
            if (! hash_equals($ringkasan['sidik'], $data['sidik'])) {
                throw new CheckoutGagal('berubah', 'Harga, isi keranjang, atau diskon berubah sejak halaman dibuka. Total sekarang '
                    .Rupiah::format($ringkasan['total']).'. Pesanan belum dibuat. Periksa lagi, lalu tekan Buat Pesanan.');
            }

            $order = Order::create([
                'order_number' => NomorInvoice::berikutnya(),
                'kunci_checkout' => $data['kunci'],
                'user_id' => $user->id,
                'business_id' => $items->first()->product->business_id,
                'voucher_id' => $ringkasan['voucher']?->id,
                'nama_pembeli' => $data['nama_pembeli'],
                'no_wa_pembeli' => $data['no_wa_pembeli'],
                'metode_penyerahan' => $data['metode_penyerahan'],
                'alamat_pengiriman' => $data['alamat_pengiriman'] ?? null,
                'catatan_pembeli' => $data['catatan_pembeli'] ?? null,
                'total_harga' => $ringkasan['subtotal'],
                'diskon_nominal' => $ringkasan['diskon'],
                'total_bayar' => $ringkasan['total'],
                'status_pembayaran' => 'pending',
                'status_pesanan' => 'baru',
                'batas_bayar_at' => now()->addHours(self::JAM_BAYAR),
            ]);

            foreach ($items as $item) {
                $order->items()->create([
                    'product_id' => $item->product_id,
                    'nama_produk' => $item->product->nama_produk,
                    'jumlah' => $item->jumlah,
                    'harga_satuan' => (int) $item->product->harga,
                    'subtotal' => $item->subtotal(),
                ]);
                $item->product->decrement('stock', $item->jumlah);
            }
            CartItem::where('user_id', $user->id)->delete();

            return $order;
        }, 5);
    }

    private static function rapikanKode(?string $kode): string
    {
        return mb_strtoupper(trim((string) $kode));
    }
}
