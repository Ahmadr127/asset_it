<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PIC tindak lanjut harus menunjuk ke `db_user.users`, bukan `users` lokal.
 *
 * Tabel `users` lokal hanya berisi akun aplikasi (praktis cuma Administrator),
 * sedangkan PIC pekerjaan adalah pegawai rumah sakit di `db_user`. Foreign key
 * lama memaksa dropdown PIC hanya berisi akun login. Konvensi ini sama dengan
 * `assets.pic_user_id` yang juga menyimpan id `db_user` tanpa FK.
 *
 * Nama PIC tetap disalin ke `pic_name` sebagai snapshot.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('follow_up_actions', function (Blueprint $table) {
            $table->dropForeign(['pic_user_id']);
            $table->index('pic_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('follow_up_actions', function (Blueprint $table) {
            $table->dropIndex(['pic_user_id']);
            $table->foreign('pic_user_id')->references('id')->on('users')->nullOnDelete();
        });
    }
};
