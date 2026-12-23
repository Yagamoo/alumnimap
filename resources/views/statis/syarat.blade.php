@extends('statis.kerangka', ['draf' => true])
@section('title', 'Syarat & Ketentuan')
@section('ringkas', 'Aturan memakai AlumniMap Amikom untuk pembeli dan pemilik usaha.')
@section('isi')
    <p>Berlaku sejak: [ISI]. Pengelola: [ISI].</p>

    <h2>1. Akun</h2>
    <ul>
        <li>Data yang Anda isi harus benar dan milik Anda sendiri.</li>
        <li>Akun masyarakat langsung aktif. Akun alumni harus menunggu admin DAK memeriksa ijazah atau SKL sebelum bisa mendaftarkan usaha.</li>
        <li>Akun terkunci selama 15 menit setelah 5 kali gagal masuk berturut-turut.</li>
    </ul>

    <h2>2. Usaha dan produk</h2>
    <ul>
        <li>Hanya alumni terverifikasi yang bisa mendaftarkan usaha. Usaha harus berada di Indonesia dan tampil untuk publik setelah disetujui admin.</li>
        <li>Pemilik usaha bertanggung jawab atas isi profil, harga, stok, dan produknya.</li>
        <li>Mengubah nama, titik lokasi, atau NIB usaha yang sudah disetujui membuat usaha perlu diperiksa ulang.</li>
    </ul>

    <h2>3. Pesanan dan pembayaran</h2>
    <ul>
        <li>Satu keranjang hanya untuk satu usaha. Untuk membeli dari usaha lain, buat pesanan terpisah.</li>
        <li>Pembayaran diproses lewat Midtrans. Batas bayar {{ \App\Support\Checkout::JAM_BAYAR }} jam sejak pesanan dibuat. Setelah itu pesanan dibatalkan otomatis dan stok dikembalikan.</li>
        <li>Pembeli memilih mengambil barang di tempat atau dikirim lewat kurir.</li>
        <li><b>Ongkir di luar total pembayaran.</b> Ongkir disepakati langsung oleh pembeli dan penjual lewat WhatsApp.</li>
    </ul>

    <h2>4. Pembatalan</h2>
    <ul>
        <li>Pesanan yang belum dibayar bisa dibatalkan sendiri oleh pembeli.</li>
        <li>Pesanan yang sudah dibayar hanya bisa dibatalkan lewat admin. Penjual mengajukan pembatalan beserta alasannya, lalu admin menyetujui atau menolaknya.</li>
        <li>Selama menunggu keputusan admin, pesanan tidak bisa dilanjutkan.</li>
    </ul>

    <h2>5. Pengembalian dana</h2>
    <ul>
        <li>Dana pesanan yang dibatalkan setelah dibayar dikembalikan secara manual oleh admin, di luar aplikasi.</li>
        <li>Admin menghubungi pembeli lewat nomor WhatsApp pada pesanan. Tanggal dan catatan pengembalian tampil di detail pesanan.</li>
    </ul>

    <h2>6. Ulasan dan laporan</h2>
    <ul>
        <li>Setiap akun hanya bisa memberi satu ulasan untuk satu usaha, dan bisa mengubahnya. Pemilik tidak bisa mengulas usahanya sendiri.</li>
        <li>Ulasan tidak boleh memuat tautan atau kata kasar.</li>
        <li>Pengguna yang sudah masuk bisa melaporkan usaha. Admin meninjau laporan dan menentukan tindakannya.</li>
    </ul>

    <h2>7. Suspend dan penghapusan</h2>
    <ul>
        <li>Admin bisa melakukan suspend pada usaha atau akun yang melanggar ketentuan. Usaha yang disuspend tidak tampil untuk publik, dan akun yang disuspend tidak bisa masuk.</li>
        <li>Suspend membatalkan pesanan yang belum dibayar. Pesanan yang sudah dibayar tetap diselesaikan dan ditangani admin.</li>
        <li>Usaha dan akun tidak bisa dihapus selama masih punya pesanan aktif.</li>
    </ul>

    <h2>8. Kontak</h2>
    <p>Pertanyaan tentang ketentuan ini: [ISI].</p>
@endsection
