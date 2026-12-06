<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * API assets_rs tidak memiliki "jenis perangkat PM", sehingga profil lokal
     * harus boleh dibuat tanpa jenis. Snapshot mentah API juga disimpan agar
     * seluruh field master (kode, po, deskripsi, umur, dsb) dapat ditampilkan.
     */
    public function up(): void
    {
        Schema::table('assets', function (Blueprint $table) {
            $table->foreignId('device_type_id')->nullable()->change();
            $table->jsonb('api_payload')->nullable();
        });
    }

    public function down(): void
    {
        $fallback = DB::table('device_types')->orderBy('sort_order')->value('id');

        if ($fallback) {
            DB::table('assets')->whereNull('device_type_id')->update(['device_type_id' => $fallback]);
        }

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn('api_payload');
            $table->foreignId('device_type_id')->nullable(false)->change();
        });
    }
};
