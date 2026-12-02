<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('trx_laporan_warga') || ! Schema::hasColumn('trx_laporan_warga', 'kode_tiket')) {
            return;
        }

        Schema::table('trx_laporan_warga', function (Blueprint $table): void {
            $table->string('kode_tiket', 40)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('trx_laporan_warga') || ! Schema::hasColumn('trx_laporan_warga', 'kode_tiket')) {
            return;
        }

        if (DB::table('trx_laporan_warga')->whereRaw('LENGTH(kode_tiket) > 20')->exists()) {
            throw new RuntimeException('Cannot shorten ticket codes while codes longer than 20 characters exist.');
        }

        Schema::table('trx_laporan_warga', function (Blueprint $table): void {
            $table->string('kode_tiket', 20)->change();
        });
    }
};
