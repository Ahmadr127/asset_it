<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak pembatalan plan.
 *
 * Sebelumnya pembatalan hanya mengubah `status` menjadi `Dibatalkan` dan
 * menempelkan teks waktu ke `notes`, sehingga tidak ada cara menampilkan
 * "dibatalkan oleh siapa" secara terpisah dari catatan bebas.
 *
 * `cancelled_by` menunjuk ke `users` lokal (akun login aplikasi), karena
 * pembatalan dilakukan oleh pengguna yang sedang login — berbeda dengan
 * `assets.pic_user_id` / `follow_up_actions.pic_user_id` yang menunjuk ke
 * `db_user.users` (pegawai rumah sakit).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancellation_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('maintenance_plans', function (Blueprint $table) {
            $table->dropForeign(['cancelled_by']);
            $table->dropColumn(['cancelled_at', 'cancelled_by', 'cancellation_reason']);
        });
    }
};
