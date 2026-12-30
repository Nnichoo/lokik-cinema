<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('pemesanan', function (Blueprint $t) {
            $t->enum('dibatalkan_oleh',['PELANGGAN','BIOSKOP'])->nullable()->after('cancelled_at');
            // When the customer first opened an order that the cinema cancelled.
            $t->dateTime('dilihat_at')->nullable()->after('dibatalkan_oleh');
        });
    }
    public function down(): void {
        Schema::table('pemesanan', fn (Blueprint $t) => $t->dropColumn(['dibatalkan_oleh','dilihat_at']));
    }
};
