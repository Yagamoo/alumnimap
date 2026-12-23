@extends('email.kerangka')
@section('isi')
        <p>Kata sandi akun Anda diubah pada {{ $waktu }}. Semua perangkat sudah dikeluarkan, jadi silakan masuk lagi dengan kata sandi baru.</p>
        <p style="margin-bottom:0;">Jika bukan Anda yang mengubahnya, segera <a href="{{ $urlLupa }}" style="color:#581c87;">atur ulang kata sandi</a> dan hubungi admin DAK.</p>
@endsection
