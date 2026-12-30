<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
    public function up(): void {
        Schema::table('users', fn (Blueprint $t) => $t->enum('role',['PELANGGAN','ADMIN','PETUGAS'])->default('PELANGGAN')->change());
        Schema::table('films', fn (Blueprint $t) => $t->string('poster_path')->nullable()->after('poster_url'));
        Schema::table('pemesanan', function (Blueprint $t) {
            $t->dateTime('dipakai_at')->nullable()->after('dilihat_at');
            $t->foreignId('diperiksa_oleh')->nullable()->after('dipakai_at')->constrained('users')->nullOnDelete();
        });
        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary(); $t->string('token'); $t->timestamp('created_at')->nullable();
        });
    }
    public function down(): void {
        Schema::dropIfExists('password_reset_tokens');
        Schema::table('pemesanan', function (Blueprint $t) {$t->dropConstrainedForeignId('diperiksa_oleh');$t->dropColumn('dipakai_at');});
        Schema::table('films', fn (Blueprint $t) => $t->dropColumn('poster_path'));
        // The old column has no PETUGAS; keep those accounts, but without any special access.
        DB::table('users')->where('role','PETUGAS')->update(['role'=>'PELANGGAN']);
        Schema::table('users', fn (Blueprint $t) => $t->enum('role',['PELANGGAN','ADMIN'])->default('PELANGGAN')->change());
    }
};
