<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('nama',100); $t->string('email')->unique(); $t->string('password');
            $t->enum('role',['PELANGGAN','ADMIN'])->default('PELANGGAN');
            $t->unsignedBigInteger('saldo')->default(500000); $t->timestamps();
        });
        Schema::create('films', function (Blueprint $t) {
            $t->id(); $t->string('judul'); $t->string('genre',100); $t->unsignedSmallInteger('durasi_menit');
            $t->string('rating',20); $t->text('sinopsis'); $t->string('poster_url')->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('studios', function (Blueprint $t) {
            $t->id(); $t->string('bioskop'); $t->string('nama'); $t->enum('tipe',['REGULAR','PREMIERE','IMAX']);
            $t->unsignedTinyInteger('baris'); $t->unsignedTinyInteger('kolom'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('kursi', function (Blueprint $t) {
            $t->id(); $t->foreignId('studio_id')->constrained('studios')->restrictOnDelete();
            $t->string('kode',8); $t->string('baris_label',2); $t->unsignedTinyInteger('nomor');
            $t->boolean('is_active')->default(true); $t->timestamps(); $t->unique(['studio_id','kode']);
        });
        Schema::create('jadwal', function (Blueprint $t) {
            $t->id(); $t->foreignId('film_id')->constrained('films')->restrictOnDelete();
            $t->foreignId('studio_id')->constrained('studios')->restrictOnDelete();
            $t->dateTime('mulai_at'); $t->dateTime('selesai_at'); $t->unsignedBigInteger('harga_dasar');
            $t->boolean('is_active')->default(true); $t->timestamps();
            $t->index(['studio_id','mulai_at','selesai_at']);
        });
        Schema::create('pemesanan', function (Blueprint $t) {
            $t->id(); $t->string('kode_booking',32)->unique();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('jadwal_id')->constrained('jadwal')->restrictOnDelete();
            $t->enum('status',['PENDING','PAID','EXPIRED','CANCELLED'])->default('PENDING');
            $t->unsignedBigInteger('total'); $t->dateTime('expires_at');
            $t->dateTime('paid_at')->nullable(); $t->dateTime('cancelled_at')->nullable(); $t->timestamps();
            $t->index(['status','expires_at']);
        });
        Schema::create('detail_pemesanan', function (Blueprint $t) {
            $t->id(); $t->foreignId('pemesanan_id')->constrained('pemesanan')->restrictOnDelete();
            $t->foreignId('jadwal_id')->constrained('jadwal')->restrictOnDelete();
            $t->foreignId('kursi_id')->constrained('kursi')->restrictOnDelete();
            $t->unsignedBigInteger('harga_satuan'); $t->dateTime('released_at')->nullable();
            $t->timestamps(); $t->unique(['pemesanan_id','kursi_id']);
        });
        // MySQL allows repeated NULL keys. Released details have NULL active keys.
        // Even concurrent claims cannot acquire an already-held (jadwal, kursi) pair.
        DB::statement('ALTER TABLE detail_pemesanan ADD active_jadwal_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(released_at IS NULL, jadwal_id, NULL)) STORED');
        DB::statement('ALTER TABLE detail_pemesanan ADD active_kursi_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(released_at IS NULL, kursi_id, NULL)) STORED');
        DB::statement('CREATE UNIQUE INDEX details_only_one_active_seat ON detail_pemesanan (active_jadwal_id, active_kursi_id)');
        Schema::create('transaksi_saldo', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('pemesanan_id')->nullable()->constrained('pemesanan')->restrictOnDelete();
            $t->enum('jenis',['TOPUP','PAYMENT','REFUND']); $t->unsignedBigInteger('jumlah');
            $t->unsignedBigInteger('saldo_setelah'); $t->string('request_key',100)->unique(); $t->timestamps();
            $t->index(['user_id','created_at']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('transaksi_saldo'); Schema::dropIfExists('detail_pemesanan');
        Schema::dropIfExists('pemesanan'); Schema::dropIfExists('jadwal'); Schema::dropIfExists('kursi');
        Schema::dropIfExists('studios'); Schema::dropIfExists('films'); Schema::dropIfExists('users');
    }
};
