@php($links = ['home'=>'Beranda','about'=>'Profil','skills'=>'Keahlian','projects'=>'Proyek','certificates'=>'Sertifikat','contact'=>'Kontak'])
<header>
    <a class="brand" href="#home"><b>GS</b></a>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
    <button id="theme" hidden aria-label="Ubah tema">&#9788;</button>
    <button id="menu" aria-controls="drawer" aria-expanded="false" data-open="drawer">Menu</button>
</header>
<dialog id="drawer" aria-label="Navigasi">
    <form method="dialog"><button>Tutup &times;</button></form>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
</dialog>
