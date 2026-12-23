@extends('layouts.admin')
@section('title', 'Masuk')
@section('content')
    <form class="card fields" method="post" action="{{ route('admin.login') }}">
        @csrf
        <small>Portofolio</small>
        <h1>Masuk admin</h1>
        <label>Email
            <input type="email" name="email" autocomplete="username" value="{{ is_string(old('email')) ? old('email') : '' }}" required maxlength="255">
        </label>
        <label>Kata sandi
            <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="primary">Masuk</button>
    </form>
@endsection
