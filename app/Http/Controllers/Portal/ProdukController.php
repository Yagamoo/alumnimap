<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\ProdukRequest;
use App\Models\Business;
use App\Models\FotoProduct;
use App\Models\Product;
use App\Support\PilihUsaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProdukController extends Controller
{
    public function index(Request $request): View
    {
        $pilih = PilihUsaha::dari($request);

        return view('portal.produk.index', [
            ...$pilih,
            'produk' => $pilih['usaha']?->products()->with('fotoProducts')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Business $business): View
    {
        Gate::authorize('kelolaKatalog', $business);

        return view('portal.produk.form', ['usaha' => $business, 'produk' => new Product]);
    }

    public function store(ProdukRequest $request, Business $business): RedirectResponse
    {
        $this->simpan($request, $business->products()->make());

        return $this->keDaftar($business->id, 'Produk ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $this->izinkan($product);

        return view('portal.produk.form', ['usaha' => $product->business, 'produk' => $product]);
    }

    public function update(ProdukRequest $request, Product $product): RedirectResponse
    {
        $stokTerbaru = $this->simpan($request, $product);

        if ($stokTerbaru !== null) {
            return back()
                ->withInput(['stock' => $stokTerbaru, 'stock_awal' => $stokTerbaru] + $request->except('foto'))
                ->withErrors(['stock' => "Stok berubah menjadi {$stokTerbaru} sejak form ini dibuka, kemungkinan karena ada pesanan. Perubahan belum disimpan. Stok terbaru sudah diisikan, periksa lagi lalu simpan."]);
        }

        return $this->keDaftar($product->business_id, 'Perubahan produk tersimpan.');
    }

    public function status(Request $request, Product $product): RedirectResponse
    {
        $this->izinkan($product);
        $aktif = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];
        $product->update(['is_active' => $aktif]);

        return back()->with('success', "Produk {$product->nama_produk} ".($aktif ? 'diaktifkan.' : 'dinonaktifkan dan tidak tampil di halaman usaha.'));
    }

    /** Soft delete. Berkas foto disimpan karena produknya masih dirujuk riwayat pesanan. */
    public function destroy(Product $product): RedirectResponse
    {
        $this->izinkan($product);
        $product->delete();

        return back()->with('success', "Produk {$product->nama_produk} dihapus.");
    }

    public function hapusFoto(Product $product, FotoProduct $foto): RedirectResponse
    {
        $this->izinkan($product);
        abort_unless($foto->product_id === $product->id, 404);

        $foto->delete();
        Storage::disk('public')->delete($foto->foto_produk);

        return back()->with('success', 'Foto dihapus.');
    }

    // ----------------------------------------------------------------

    private function izinkan(Product $product): void
    {
        Gate::authorize('kelolaKatalog', $product->business ?? abort(404));
    }

    /**
     * Stok hanya ditulis jika penjual memang mengubahnya, supaya tidak menimpa pengurangan karena pesanan.
     *
     * @return ?int stok terbaru jika bentrok (tidak ada yang disimpan), atau null jika tersimpan
     */
    private function simpan(ProdukRequest $request, Product $product): ?int
    {
        return DB::transaction(function () use ($request, $product) {
            $data = $request->safe()->except(['foto', 'stock_awal']);

            if ($product->exists) {
                $product = Product::lockForUpdate()->findOrFail($product->id);
                $awal = (int) $request->validated('stock_awal');
                if ((int) $data['stock'] === $awal) {
                    unset($data['stock']);
                } elseif ($product->stock !== $awal) {
                    return $product->stock;
                }
            }

            $product->fill($data)->save();
            foreach ($request->file('foto', []) as $berkas) {
                $product->fotoProducts()->create(['foto_produk' => $berkas->store('produk', 'public')]);
            }

            return null;
        });
    }

    private function keDaftar(int $usaha, string $pesan): RedirectResponse
    {
        return redirect()->route('portal.produk.index', ['usaha' => $usaha])->with('success', $pesan);
    }
}
