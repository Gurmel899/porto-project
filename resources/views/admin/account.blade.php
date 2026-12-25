@extends('layouts.admin')
@section('title', 'Pengaturan akun')
@section('content')
    <small>Identitas login</small>
    <div class="heading"><h1>Pengaturan akun</h1><a href="{{ route('admin.security') }}">Keamanan &amp; 2FA &rarr;</a></div>
    <form class="card fields" method="post" action="{{ route('admin.account.update') }}">
        @csrf
        @method('PATCH')
        <p>Perubahan akun ini tidak mengubah profil publik.</p>
        @foreach(['name' => 'Nama', 'email' => 'Email'] as $field => $label)
            <label>{{ $label }}
                <input type="{{ $field === 'email' ? 'email' : 'text' }}" name="{{ $field }}" required
                       value="{{ is_string(old($field)) ? old($field) : auth()->user()->{$field} }}" autocomplete="{{ $field }}">
            </label>
        @endforeach
        <label>Kata sandi saat ini
            <input type="password" name="current_password" required autocomplete="current-password">
        </label>
        <label>Kata sandi baru (opsional, 12-72 karakter)
            <input type="password" name="password" autocomplete="new-password" minlength="12" maxlength="72">
        </label>
        <label>Ulangi kata sandi baru
            <input type="password" name="password_confirmation" autocomplete="new-password">
        </label>
        <button class="primary">Simpan perubahan</button>
    </form>
@endsection
