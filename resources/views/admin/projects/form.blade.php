@extends('layouts.admin')
@section('title', $project->exists ? 'Edit proyek' : 'Tambah proyek')
@section('content')
    <div class="heading"><h1>@yield('title')</h1><a href="{{ route('admin.projects.index') }}">Semua proyek</a></div>
    <form class="card fields project-editor" method="post" enctype="multipart/form-data"
          action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}">
        @csrf
        @if($project->exists)
            @method('PATCH')
        @endif
        <fieldset>
            <legend>Informasi proyek</legend>
            <label>Judul<input name="title" required maxlength="120" value="{{ old('title', $project->title) }}"></label>
            <label>Kategori<input name="category" required list="categories" maxlength="40" value="{{ old('category', $project->category) }}"></label>
            <datalist id="categories">
                @foreach($categories as $category)<option value="{{ $category }}"></option>@endforeach
            </datalist>
            <label>Tahun<input type="number" name="year" min="1900" max="2100" value="{{ old('year', $project->year) }}"></label>
            <label>Status pengerjaan
                <select name="status">
                    @foreach(['Selesai', 'Dalam pengembangan', 'Pemeliharaan'] as $status)
                        <option @selected(old('status', $project->status) === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label>Ringkasan<textarea name="description" required maxlength="600" rows="3">{{ old('description', $project->description) }}</textarea></label>
        </fieldset>
        <fieldset>
            <legend>Teknologi dan studi kasus</legend>
            <div class="choices">
                @foreach($skills as $skill)
                    <label class="choice"><input type="checkbox" name="skills[]" value="{{ $skill->id }}"
                        @checked(in_array($skill->id, (array) (session()->hasOldInput() ? old('skills', []) : $project->skills->modelKeys())))>{{ $skill->name }}
                        @if(!$skill->visible || $skill->archived) (tersembunyi) @endif
                    </label>
                @endforeach
            </div>
            <label>Teknologi tambahan<input name="stack" maxlength="255" value="{{ old('stack', $project->stack) }}"></label>
            @foreach(['problem'=>'Masalah','solution'=>'Solusi','outcome'=>'Hasil'] as $key=>$label)
                <label>{{ $label }}<textarea name="{{ $key }}" maxlength="4000" rows="3">{{ old($key, $project->$key) }}</textarea></label>
            @endforeach
            @foreach(['github_url'=>'GitHub','demo_url'=>'Live Demo'] as $key=>$label)
                <label>{{ $label }}<input type="url" name="{{ $key }}" placeholder="https://" maxlength="1000" value="{{ old($key, $project->$key) }}"></label>
            @endforeach
        </fieldset>
        <fieldset>
            <legend>Gambar</legend>
            <span>JPG, PNG, WebP. Maksimal 2 MB per gambar dan 7 MB per simpan. Galeri hingga 8 gambar.</span>
            @if($project->thumbnail)
                <img src="{{ route('project.media', [$project, 'cover']) }}" alt="Sampul saat ini">
                <label class="choice"><input type="checkbox" name="remove_cover" value="1">Lepas sampul</label>
            @endif
            <label>Sampul<input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
            <div class="choices">
                @foreach($project->gallery ?? [] as $index=>$path)
                    <label class="choice">
                        <img src="{{ route('project.media', [$project, $index]) }}" alt="Gambar {{ $loop->iteration }}">
                        <input type="checkbox" name="remove[]" value="{{ $index }}">Lepas
                    </label>
                @endforeach
            </div>
            <label>Tambah gambar galeri<input type="file" multiple name="images[]" accept="image/jpeg,image/png,image/webp"></label>
        </fieldset>
        <fieldset>
            <legend>Publikasi</legend>
            <label>Urutan<input type="number" name="position" min="0" max="99999" required value="{{ old('position', $project->position ?? 10) }}"></label>
            @foreach(['featured'=>'Jadikan unggulan','published'=>'Tampilkan di website'] as $key=>$label)
                <input type="hidden" name="{{ $key }}" value="0">
                <label class="choice"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, $project->$key))>{{ $label }}</label>
            @endforeach
            <span>Proyek unggulan tampil lebih dulu. Kosongkan pilihan tampil untuk menyimpan draf.</span>
        </fieldset>
        <button class="primary">Simpan proyek</button>
    </form>
@endsection
