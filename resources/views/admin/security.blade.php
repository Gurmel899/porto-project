@extends('layouts.admin')
@section('title', 'Keamanan')
@section('content')
    <div class="heading"><h1>Keamanan akun</h1><a href="{{ route('admin.account') }}">Pengaturan akun &rarr;</a></div>
    <section class="card" style="margin-bottom:20px">
        <h2>Autentikasi dua faktor (2FA)</h2>
        @unless($available)
            <p>Modul 2FA menunggu migrasi database. Autentikasi Anda saat ini tidak berubah.</p>
        @else
            @if($codes)
                <div role="status" style="margin-bottom:20px">
                    <h3>Simpan kode pemulihan sekarang</h3>
                    <p>Kode ditampilkan sekali, masing-masing berlaku sekali. Simpan di tempat aman dan jangan bagikan.</p>
                    <ul>
                        @foreach($codes as $code)
                            <li><code>{{ $code }}</code></li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if(auth()->user()->two_factor_secret)
                <p>2FA aktif. Tersisa {{ count(auth()->user()->two_factor_recovery_hashes ?? []) }} kode pemulihan.</p>
                <form class="fields" method="post" action="{{ route('admin.security.recovery') }}">
                    @csrf
                    <h3>Perbarui kode pemulihan</h3>
                    <p>Kode lama menjadi tidak berlaku.</p>
                    <label>Kata sandi saat ini<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <label>Kode autentikator atau pemulihan<input name="code" type="password" maxlength="40" required autocomplete="one-time-code"></label>
                    <button class="primary">Buat kode pemulihan baru</button>
                </form>
                <hr style="margin:26px 0">
                <form class="fields" method="post" action="{{ route('admin.security.disable') }}">
                    @csrf
                    <h3>Nonaktifkan 2FA</h3>
                    <label>Kata sandi saat ini<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <label>Kode autentikator atau pemulihan<input name="code" type="password" maxlength="40" required autocomplete="one-time-code"></label>
                    <button>Nonaktifkan autentikasi dua faktor</button>
                </form>
            @elseif($secret)
                <p>Tambahkan akun secara manual di aplikasi autentikator (mis. Google Authenticator). Pilih berbasis waktu, bukan penghitung.</p>
                <p><strong>Nama akun:</strong> Portofolio Admin</p>
                <p><strong>Kunci:</strong> <code>{{ $secret }}</code></p>
                <p>Jangan bagikan kunci ini. Persiapan berlaku 10 menit.</p>
                <form class="fields" method="post" action="{{ route('admin.security.confirm') }}">
                    @csrf
                    <label>Kata sandi saat ini<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <label>Kode 6 digit<input name="code" type="password" maxlength="6" minlength="6" inputmode="numeric" required autocomplete="one-time-code"></label>
                    <button class="primary">Konfirmasi dan aktifkan 2FA</button>
                </form>
            @else
                <p>2FA belum aktif. Tambahkan autentikator untuk melindungi akun admin jika kata sandi diketahui pihak lain.</p>
                <form class="fields" method="post" action="{{ route('admin.security.start') }}">
                    @csrf
                    <label>Kata sandi saat ini<input name="current_password" type="password" required autocomplete="current-password"></label>
                    <button class="primary">Siapkan autentikasi dua faktor</button>
                </form>
            @endif
        @endunless
    </section>
    <section class="card">
        <h2>Riwayat aktivitas admin</h2>
        <p>Catatan hanya menyimpan jenis tindakan, akun, waktu, dan status HTTP; bukan isi formulir, alamat IP, atau kredensial. Status HTTP menerangkan hasil permintaan, bukan selalu keberhasilan perubahan.</p>
        @if($history)
            @forelse($history as $entry)
                <div class="row">
                    <div><b>{{ $entry->actor ?? 'Tidak diketahui' }}</b><br>{{ $entry->event }}</div>
                    <div>{{ $entry->route_name ?? 'Autentikasi' }} @if($entry->http_status) &middot; HTTP {{ $entry->http_status }} @endif</div>
                    <time>{{ \Illuminate\Support\Carbon::parse($entry->created_at, config('app.timezone'))->timezone(config('app.display_timezone'))->format('d/m/Y H:i T') }}</time>
                </div>
            @empty
                <p>Belum ada aktivitas yang tercatat.</p>
            @endforelse
            @include('admin.pager', ['pages' => $history])
        @else
            <p>Riwayat aktivitas menunggu migrasi database.</p>
        @endif
    </section>
@endsection
