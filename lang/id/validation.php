<?php
return [
    'accepted'=>':Attribute harus dicentang.','current_password'=>'Kata sandi lama salah.','dimensions'=>':Attribute minimal berukuran 200×300 piksel.',
    'image'=>':Attribute harus berupa gambar.','mimes'=>':Attribute harus berformat JPG, PNG, atau WebP.','uploaded'=>':Attribute gagal diunggah. Ukuran maksimal 1,8 MB.',
    'custom'=>['usia'=>['accepted'=>'Film ini untuk penonton 17 tahun ke atas. Centang konfirmasi usia dulu.'],'poster'=>['max'=>'Poster maksimal 1,8 MB.']],
    'after'=>':Attribute harus setelah waktu sekarang.','array'=>':Attribute tidak valid.','confirmed'=>'Konfirmasi :attribute tidak cocok.',
    'date'=>':Attribute bukan tanggal yang valid.','distinct'=>':Attribute tidak boleh dipilih dua kali.','email'=>':Attribute harus berupa alamat email yang valid.',
    'exists'=>':Attribute yang dipilih tidak ditemukan.','in'=>':Attribute yang dipilih tidak tersedia.','integer'=>':Attribute harus berupa angka bulat.',
    'max'=>['array'=>':Attribute maksimal :max.','numeric'=>':Attribute maksimal :max.','string'=>':Attribute maksimal :max karakter.'],
    'min'=>['array'=>'Pilih minimal :min :attribute.','numeric'=>':Attribute minimal :min.','string'=>':Attribute minimal :min karakter.'],
    'required'=>':Attribute wajib diisi.','string'=>':Attribute harus berupa teks.','unique'=>':Attribute sudah terdaftar.',
    'url'=>':Attribute harus berupa tautan lengkap, misalnya https://contoh.id/poster.jpg.','uuid'=>'Permintaan tidak valid. Muat ulang halaman lalu coba lagi.',
    'attributes'=>['nama'=>'nama','email'=>'email','password'=>'kata sandi','kursi'=>'kursi','kursi.*'=>'kursi','nominal'=>'nominal','judul'=>'judul','genre'=>'genre',
        'durasi_menit'=>'durasi','rating'=>'rating usia','sinopsis'=>'sinopsis','poster_url'=>'tautan poster','bioskop'=>'nama bioskop','tipe'=>'tipe studio',
        'baris'=>'jumlah baris','kolom'=>'jumlah kursi per baris','film_id'=>'film','studio_id'=>'studio','mulai_at'=>'waktu tayang','harga_dasar'=>'harga dasar','password_lama'=>'kata sandi lama','poster'=>'poster','usia'=>'konfirmasi usia'],
];
