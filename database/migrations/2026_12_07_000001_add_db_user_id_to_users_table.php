<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tautkan profil akses lokal ke pengguna `db_user`.
     *
     * Autentikasi (username/email + password) sepenuhnya memakai `db_user.users`;
     * tabel `users` lokal hanya menyimpan role, status aktif, dan penanda keamanan.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('db_user_id')->nullable()->after('id')->unique();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['db_user_id']);
            $table->dropColumn('db_user_id');
        });
    }
};
