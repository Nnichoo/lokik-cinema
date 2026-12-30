<form class="form form-2" method="post" enctype="multipart/form-data" action="{{ $film?route('admin.films.update',$film):route('admin.films.store') }}">@csrf @if($film)@method('PUT')@endif
    <input type="hidden" name="_form" value="{{ $kunci }}">
    <label>Judul<input class="field" name="judul" value="{{ $lama($kunci,'judul',$film?->judul) }}" required maxlength="255"></label>
    <label>Genre<input class="field" name="genre" value="{{ $lama($kunci,'genre',$film?->genre) }}" required maxlength="100"></label>
    <label>Tahun rilis (boleh kosong)<input class="field" type="number" name="tahun" value="{{ $lama($kunci,'tahun',$film?->tahun) }}" min="1888" max="{{ now()->year+5 }}"></label>
    <label>Durasi (menit)<input class="field" type="number" name="durasi_menit" value="{{ $lama($kunci,'durasi_menit',$film?->durasi_menit) }}" min="1" max="600" required></label>
    <label class="full">Rating usia<input class="field" name="rating" value="{{ $lama($kunci,'rating',$film?->rating) }}" placeholder="13+" required maxlength="20"></label>
    <label class="full">Sinopsis<textarea class="field" name="sinopsis" required maxlength="5000">{{ $lama($kunci,'sinopsis',$film?->sinopsis) }}</textarea></label>
    <div class="full poster-field">
        @if($film?->poster_path)<img src="{{ asset('storage/'.$film->poster_path) }}" alt="Poster sekarang" width="72" height="108" loading="lazy">@endif
        <div><label>Unggah poster (JPG, PNG, atau WebP)<input class="field" type="file" name="poster" accept="image/jpeg,image/png,image/webp" data-shrink></label>
        @if($film?->poster_path)<label class="check-line"><input type="checkbox" name="hapus_poster" value="1"> Hapus poster yang diunggah</label>@endif</div>
    </div>
    <label class="full">Atau tautan poster (boleh kosong)<input class="field" type="url" name="poster_url" value="{{ $lama($kunci,'poster_url',$film?->poster_url) }}"></label>
    <button class="btn btn-primary full">{{ $film?'Simpan perubahan':'Simpan film' }}</button>
</form>
