@extends('layouts.admin')
@section('title', 'Verifikasi dua faktor')
@section('content')
    <form class="card fields" method="post" action="{{ route('admin.two-factor.verify') }}">
        @csrf
        <small>Keamanan akun</small>
        <h1>Verifikasi dua faktor</h1>
        <p>Masukkan kode 6 digit dari aplikasi autentikator atau satu kode pemulihan.</p>
        <label>Kode autentikator atau pemulihan
            <input name="code" type="password" autocomplete="one-time-code" maxlength="40" required autofocus>
        </label>
        <button class="primary">Verifikasi dan masuk</button>
        <a href="{{ route('login') }}">Kembali ke halaman masuk</a>
    </form>
@endsection
