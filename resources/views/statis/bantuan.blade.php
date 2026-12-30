@extends('statis.kerangka')
@section('title', 'Pusat Bantuan')
@section('ringkas', 'Langkah singkat memakai AlumniMap Amikom.')
@section('isi')
    @php
        $bagian = [
            'daftar' => 'Mendaftar akun', 'lupa-sandi' => 'Lupa kata sandi', 'tambah-usaha' => 'Menambah usaha', 'membeli' => 'Membeli produk',
            'cek-bayar' => 'Mengecek status pembayaran', 'proses-pesanan' => 'Memproses pesanan (penjual)',
            'pencairan' => 'Mencairkan dana (penjual)', 'statistik' => 'Membaca statistik usaha (penjual)', 'pembatalan' => 'Membatalkan pesanan', 'forum' => 'Memakai Forum B2B', 'ulasan' => 'Memberi ulasan', 'laporkan' => 'Melaporkan usaha', 'kontak' => 'Kontak pengelola',
        ];
    @endphp
    <nav aria-label="Daftar isi" class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
        <p class="!mt-0 text-sm font-bold text-slate-900">Daftar isi</p>
        <ul class="!list-none !pl-0 text-sm sm:columns-2">
            @foreach ($bagian as $id => $judul)<li><a href="{{ route('bantuan') }}#{{ $id }}">{{ $judul }}</a></li>@endforeach
        </ul>
    </nav>
    <p>Butuh panduan lengkap bergambar? <a href="{{ asset('panduan/panduan-alumnimap.pdf') }}" download>Unduh panduan masyarakat dan alumni (PDF)</a>.</p>

    <h2 id="daftar">{{ $bagian['daftar'] }}</h2>
    <ul>
        <li><b>Masyarakat umum:</b> isi <a href="{{ route('register.masyarakat') }}">formulir pendaftaran</a>. Akun langsung aktif.</li>
        <li><b>Alumni:</b> isi <a href="{{ route('register.alumni') }}">formulir alumni</a> dan unggah ijazah atau SKL (PDF, JPG, atau PNG, maksimal 2 MB). Admin DAK akan memeriksa berkas Anda.</li>
        <li>Alumni bisa masuk dengan email atau NIM. Status verifikasi tampil di <b>Dashboard Usaha</b>.</li>
        <li>Jika ditolak, baca alasannya di <b>Dashboard Usaha</b>, lalu pilih <b>Unggah ulang ijazah</b>.</li>
    </ul>

    <h2 id="lupa-sandi">{{ $bagian['lupa-sandi'] }}</h2>
    <ol>
        <li>Buka <a href="{{ route('password.request') }}">Lupa Kata Sandi</a> dan isi email akun Anda.</li>
        <li>Buka tautan di email yang masuk. Tautan berlaku {{ config('auth.passwords.users.expire') }} menit dan hanya bisa dipakai sekali.</li>
        <li>Buat kata sandi baru, lalu masuk lagi. Semua perangkat lain otomatis dikeluarkan.</li>
    </ol>
    <p>Jika email tidak masuk, periksa folder spam dan pastikan alamatnya sama dengan saat mendaftar. Akun yang disuspend atau dihapus tidak dikirimi email.</p>

    <h2 id="tambah-usaha">{{ $bagian['tambah-usaha'] }}</h2>
    <ol>
        <li>Pastikan akun alumni Anda sudah disetujui, lalu pilih <b>Tambah Usaha</b> di dashboard.</li>
        <li>Isi profil usaha, lokasi di peta, dan kontak. Foto sampul (JPG atau PNG, maksimal 3 MB) dan 4 foto galeri (masing-masing maksimal 2 MB) boleh ditambahkan.</li>
        <li>NIB tidak wajib. Jika diisi, nomor 13 digit dan berkasnya (PDF, JPG, atau PNG, maksimal 4 MB) harus lengkap.</li>
        <li>Pilih <b>Simpan Draft</b> untuk melanjutkan nanti, atau <b>Ajukan Verifikasi</b> jika sudah lengkap.</li>
        <li>Setelah disetujui admin, usaha dan produknya tampil untuk publik. Kelola isinya lewat menu <b>Katalog Produk</b> dan <b>Voucher Promo</b> di dashboard.</li>
    </ol>

    <h2 id="membeli">{{ $bagian['membeli'] }}</h2>
    <ol>
        <li>Masuk, buka halaman usaha atau produknya, atur jumlah, lalu pilih <b>Tambah ke Keranjang</b>. Satu keranjang hanya untuk satu usaha.</li>
        <li>Di keranjang, perubahan jumlah tersimpan otomatis.</li>
        <li>Di checkout, pilih ambil di tempat atau kirim lewat kurir. Masukkan kode voucher jika punya.</li>
        <li>Pilih <b>Buat Pesanan</b>, lalu <b>Bayar Sekarang</b>. Pembayaran diproses lewat Midtrans.</li>
        <li>Bayar dalam {{ \App\Support\Checkout::JAM_BAYAR }} jam. Setelah itu pesanan dibatalkan otomatis.</li>
    </ol>
    <p>Ongkir belum termasuk total. Setelah pesanan kurir lunas, buka detail pesanan dan tekan <b>Chat Penjual untuk Ongkir</b>. Pesan WhatsApp-nya sudah terisi.</p>

    <h2 id="cek-bayar">{{ $bagian['cek-bayar'] }}</h2>
    <p>Buka <b>Pesanan Saya</b>, pilih pesanannya, lalu tekan <b>Cek Status Pembayaran</b>. Pakai tombol ini jika Anda sudah membayar tetapi statusnya belum berubah.</p>

    <h2 id="proses-pesanan">{{ $bagian['proses-pesanan'] }}</h2>
    <ol>
        <li>Buka <b>Pesanan Masuk</b> di dashboard. Hanya pesanan yang sudah lunas yang tampil.</li>
        <li>Tekan <b>Proses Pesanan</b> saat mulai menyiapkan barang.</li>
        <li>Tekan <b>Tandai Siap Diambil</b> atau <b>Tandai Dikirim</b>, sesuai pilihan pembeli.</li>
        <li>Tekan <b>Selesaikan Pesanan</b> setelah barang diterima.</li>
    </ol>

    <h2 id="pencairan">{{ $bagian['pencairan'] }}</h2>
    <ol>
        <li>Buka <b>Pencairan Dana</b> di dashboard, lalu pilih usahanya. Pesanan masuk saldo tersedia {{ config('pencairan.masa_tunggu_hari') }} hari setelah selesai.</li>
        <li>Isi jumlah atau tekan <b>Tarik Semua</b>, lalu isi rekening tujuan. Minimal {{ \App\Support\Rupiah::format(config('pencairan.minimal')) }}, kecuali menarik semua.</li>
        <li>Periksa ringkasannya, masukkan kata sandi akun, lalu tekan <b>Kirim Pengajuan</b>.</li>
        <li>Selama statusnya <b>Diajukan</b>, pengajuan masih bisa dibatalkan.</li>
        <li>Admin mentransfer secara manual. Tanggal dan nomor referensinya tampil di riwayat.</li>
    </ol>
    <p>Jika saldo tertahan, alasannya tampil di halaman yang sama.</p>

    <h2 id="statistik">{{ $bagian['statistik'] }}</h2>
    <ul>
        <li>Buka <b>Statistik</b> di dashboard, lalu pilih usaha dan rentangnya.</li>
        <li><b>Kunjungan dan klik</b> dihitung sekali per sesi pengunjung. Kunjungan Anda sendiri dan admin tidak dihitung.</li>
        <li><b>Pembanding</b> adalah periode sebelumnya dengan jumlah hari yang sama.</li>
        <li><b>Nilai penjualan</b> memuat pesanan lunas menurut tanggal pesanan dibuat, termasuk yang masih diproses. Pesanan yang dibatalkan atau dananya ditarik bank tidak dihitung.</li>
        <li>Nilai penjualan berbeda dari saldo. Dana yang bisa dicairkan ada di <b>Pencairan Dana</b>.</li>
    </ul>

    <h2 id="pembatalan">{{ $bagian['pembatalan'] }}</h2>
    <ul>
        <li><b>Belum dibayar:</b> pembeli menekan <b>Batalkan Pesanan</b> di detail pesanan.</li>
        <li><b>Sudah dibayar:</b> pembeli menghubungi penjual. Penjual menekan <b>Ajukan Pembatalan</b> dan menulis alasannya, lalu admin yang memutuskan.</li>
        <li>Jika disetujui, admin mengembalikan dana secara manual dan mencatatnya di detail pesanan.</li>
    </ul>

    <h2 id="forum">{{ $bagian['forum'] }}</h2>
    <ul>
        <li><b>Membaca:</b> masuk dengan akun apa pun, lalu buka <a href="{{ route('forum.index') }}">Forum B2B</a>. Postingan bisa dicari dan disaring menurut kategori dan status.</li>
        <li><b>Menulis:</b> hanya untuk alumni terverifikasi. Tekan <b>Tulis Postingan</b>, pilih kategori, lalu isi judul (5 sampai 200 karakter) dan isi (20 sampai 5.000 karakter).</li>
        <li><b>Mengubah atau menghapus:</b> buka postingan Anda sendiri, lalu pilih <b>Ubah</b> atau <b>Hapus</b>.</li>
        <li><b>Menutup:</b> di postingan Anda, tekan <b>Sudah menemukan mitra</b> atau <b>Sudah selesai</b>. Postingan masih bisa dibaca, tetapi tombol WhatsApp-nya hilang. Tekan <b>Buka Kembali</b> untuk membatalkannya.</li>
        <li><b>Batas:</b> 5 postingan per jam. Postingan yang sama persis ditolak selama 24 jam.</li>
        <li>Forum belum punya kolom balasan. Jika penulis punya usaha dengan kontak bisnis, tekan <b>Hubungi lewat WhatsApp</b>.</li>
    </ul>

    <h2 id="ulasan">{{ $bagian['ulasan'] }}</h2>
    <p>Masuk, buka halaman usaha, pilih bintang, lalu kirim. Komentar boleh kosong. Jika diisi, panjangnya 10 sampai 500 karakter dan tanpa tautan. Satu akun punya satu ulasan per usaha, dan ulasannya bisa diubah.</p>
    <p>Admin bisa menghapus ulasan yang melanggar. Penulisnya mendapat notifikasi beserta alasannya, dan boleh menulis ulasan baru.</p>

    <h2 id="laporkan">{{ $bagian['laporkan'] }}</h2>
    <p>Masuk, buka halaman usaha, lalu pilih <b>Laporkan usaha ini</b>. Pilih alasannya dan jelaskan singkat. Admin meninjau setiap laporan.</p>

    <h2 id="kontak">{{ $bagian['kontak'] }}</h2>
    <p>Email atau nomor yang bisa dihubungi: [ISI].</p>
@endsection
