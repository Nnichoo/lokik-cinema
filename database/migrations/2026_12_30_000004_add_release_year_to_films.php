<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {Schema::table('films', fn (Blueprint $t) => $t->unsignedSmallInteger('tahun')->nullable()->after('judul'));}
    public function down(): void {Schema::table('films', fn (Blueprint $t) => $t->dropColumn('tahun'));}
};
