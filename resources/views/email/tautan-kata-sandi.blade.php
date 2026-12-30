@extends('email.kerangka')
@section('isi')
        <p>Kami menerima permintaan untuk mengatur ulang kata sandi akun Anda.</p>
        <p style="margin:24px 0;"><a href="{{ $url }}" style="display:inline-block;padding:12px 24px;background:#581c87;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:bold;">Atur ulang kata sandi</a></p>
        <p>Tautan ini berlaku {{ $menit }} menit dan hanya bisa dipakai sekali.</p>
        <p>Abaikan email ini jika Anda tidak memintanya. Kata sandi Anda tidak berubah.</p>
        <p style="margin-bottom:0;font-size:13px;color:#64748b;">Jika tombolnya tidak bisa dibuka, salin alamat ini ke browser:<br><span style="word-break:break-all;">{{ $url }}</span></p>
@endsection
