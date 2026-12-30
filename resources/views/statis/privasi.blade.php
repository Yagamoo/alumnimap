@extends('statis.kerangka', ['draf' => true])
@section('title', 'Kebijakan Privasi')
@section('ringkas', 'Data yang disimpan AlumniMap Amikom, siapa yang bisa melihatnya, dan layanan lain yang menerimanya.')
@section('isi')
    <p>Berlaku sejak: [ISI]. Pengelola data: [ISI].</p>

    <h2>1. Data yang disimpan</h2>
    <ul>
        <li><b>Semua akun:</b> email, kata sandi, nama, dan nomor telepon atau WhatsApp. Akun masyarakat juga menyimpan jenis kelamin.</li>
        <li><b>Alumni:</b> NIM, jenjang, program studi, tahun masuk, tahun lulus, serta berkas ijazah atau SKL.</li>
        <li><b>Usaha:</b> profil, alamat, titik lokasi, kontak, jam buka, foto, produk, voucher, serta nomor dan berkas NIB jika diisi.</li>
        <li><b>Pesanan:</b> isi keranjang, nama dan nomor WhatsApp pembeli, alamat pengiriman untuk kurir, catatan, dan status pembayaran.</li>
        <li><b>Pencairan dana:</b> jumlah, nama bank, nomor rekening, nama pemilik rekening, nomor referensi, dan bukti transfer jika ada.</li>
        <li><b>Forum B2B:</b> judul, kategori, status, isi, dan waktu postingan.</li>
        <li><b>Lainnya:</b> ulasan, laporan usaha, notifikasi, data sesi masuk, dan catatan tindakan admin serta pengajuan pencairan. Data sesi dan catatan itu memuat alamat IP.</li>
        <li><b>Statistik usaha:</b> jumlah kunjungan dan klik per usaha, tanpa mencatat siapa yang mengunjungi. Data sesi Anda menandai usaha yang sudah dihitung, supaya tidak dihitung dua kali. Pemilik usaha juga melihat ringkasan penjualannya tanpa nama atau kontak pembeli.</li>
    </ul>
    <p>Lokasi Anda pada fitur "Dekat saya" hanya dipakai untuk mencari usaha terdekat dan tidak disimpan di database.</p>

    <h2>2. Ijazah, NIB, rekening, dan kata sandi</h2>
    <ul>
        <li>Berkas ijazah dienkripsi (AES-256) dan hanya bisa dibuka admin.</li>
        <li>Berkas NIB juga dienkripsi (AES-256) dan hanya bisa dibuka pemilik usaha dan admin.</li>
        <li>Nomor rekening dienkripsi (AES-256). Admin melihat nomor lengkapnya selama pencairan diajukan atau diproses. Setelah itu, admin dan pemilik usaha hanya melihat 4 digit terakhir.</li>
        <li>Berkas bukti transfer dienkripsi (AES-256) dan hanya bisa dibuka pemilik usaha dan admin.</li>
        <li>Kata sandi disimpan dalam bentuk hash.</li>
    </ul>

    <h2>3. Data pembeli yang dilihat penjual</h2>
    <p>Penjual baru bisa membuka pesanan setelah pesanan itu sudah lunas. Penjual lalu melihat nama, nomor WhatsApp, alamat pengiriman jika memakai kurir, catatan, dan barang yang dipesan. Pesanan yang belum dibayar tidak bisa dibuka penjual.</p>

    <h2>4. Yang tampil untuk publik</h2>
    <ul>
        <li>Profil usaha yang sudah disetujui: nama, deskripsi, alamat, titik lokasi, kontak bisnis, jam buka, foto, dan produk.</li>
        <li>Pemilik usaha: nama lengkap, program studi, dan tahun masuk.</li>
        <li>Ulasan: nama pengulas, rating, dan komentar.</li>
    </ul>
    <p>Postingan forum tidak tampil untuk publik. Semua pengguna yang sudah masuk bisa membacanya, beserta nama, program studi, tahun masuk, dan usaha penulis yang sudah disetujui, termasuk kontak bisnisnya. Nomor WhatsApp pribadi penulis tidak ditampilkan. Jangan menulis data pribadi di postingan.</p>
    <p>NIM, email akun, nomor WhatsApp pribadi, ijazah, NIB, rekening, dan data pencairan tidak ditampilkan untuk publik. Nomor kontak bisnis yang diisi pemilik usaha tampil untuk publik.</p>

    <h2>5. Layanan pihak lain</h2>
    <ul>
        <li><b>Midtrans</b> memproses pembayaran. AlumniMap mengirim nomor pesanan, total, daftar barang, nama, dan nomor WhatsApp pembeli. Data kartu diisi di halaman Midtrans. AlumniMap menyimpan status pembayaran dari Midtrans, yang bisa memuat nomor kartu yang disamarkan.</li>
        <li><b>Fonnte</b> mengirim notifikasi WhatsApp. AlumniMap mengirim nomor tujuan dan isi pesan, misalnya nama, nomor pesanan, ringkasan barang dan total, jumlah pencairan, judul postingan forum yang dihapus, atau hasil verifikasi. Nomor rekening tidak pernah dikirim.</li>
        <li><b>Google (Gmail)</b> mengirim email berisi tautan atur ulang kata sandi dan pemberitahuan bahwa kata sandi sudah diubah. AlumniMap mengirim alamat email Anda dan isi pesannya. Kata sandi tidak pernah dikirim.</li>
        <li><b>OpenStreetMap</b> menyediakan gambar peta dan <b>Bunny Fonts</b> menyediakan huruf. Peramban Anda mengambilnya langsung dari layanan tersebut.</li>
        <li>Tombol Rute membuka <b>Google Maps</b>, dan tombol WhatsApp membuka <b>WhatsApp</b>.</li>
    </ul>

    <h2>6. Penyimpanan dan penghapusan</h2>
    <p>Akun, usaha, dan postingan forum yang dihapus tidak tampil lagi untuk pengguna, tetapi datanya masih tersimpan untuk riwayat pesanan, pencairan dana, dan catatan admin. Ulasan yang dihapus admin tidak tersimpan lagi sebagai ulasan, tetapi isinya tercatat di catatan admin. Admin masih bisa melihat postingan dari akun yang dihapus atau disuspend. Lama penyimpanan data: [ISI].</p>

    <h2>7. Kontak</h2>
    <p>Untuk melihat, memperbaiki, atau meminta penghapusan data Anda: [ISI].</p>
@endsection
