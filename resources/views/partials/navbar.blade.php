@php($links = ['home'=>'Beranda','about'=>'Profil', ...($timeline->has('work') ? ['timeline'=>'Pengalaman'] : ($timeline->has('education') ? ['timeline'=>'Pendidikan'] : [])), ...($timeline->has('work') && $timeline->has('education') ? ['education'=>'Pendidikan'] : []), 'skills'=>'Keahlian',...($services->isNotEmpty() ? ['services'=>'Layanan'] : []), 'projects'=>'Proyek','certificates'=>'Sertifikat',...($testimonials->isNotEmpty() ? ['testimonials'=>'Testimoni'] : []), 'contact'=>'Kontak'])
<header>
    <a class="brand" href="#home"><b>{{ $seo['brand'] }}</b></a>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
    <button id="theme" hidden aria-label="Ubah tema">&#9788;</button>
    <button id="menu" aria-controls="drawer" aria-expanded="false" data-open="drawer">Menu</button>
</header>
<dialog id="drawer" aria-label="Navigasi">
    <form method="dialog"><button>Tutup &times;</button></form>
    <nav>@foreach($links as $id => $label)<a href="#{{ $id }}">{{ $label }}</a>@endforeach</nav>
</dialog>
