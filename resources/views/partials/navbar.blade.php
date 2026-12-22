@php($links = ['home'=>'Beranda','about'=>'Profil','skills'=>'Keahlian','projects'=>'Proyek','certificates'=>'Sertifikat','contact'=>'Kontak'])
<header>
    <a href="#home"><strong>&lt;/&gt; Portofolio</strong></a>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
    <button id="menu" aria-controls="drawer" aria-expanded="false" data-open="drawer">Menu</button>
</header>
<dialog id="drawer" aria-label="Navigasi">
    <form method="dialog"><button>Tutup &times;</button></form>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
</dialog>
