<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Masalah pesanan yang diputuskan admin beserta riwayatnya. Menggantikan kolom orders.penanganan,
 * yang hanya bisa menyimpan satu penanda dan hilang begitu selesai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('masalah_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('jenis', 30); // perlu_refund, perlu_admin, permintaan_batal
            $table->string('status', 20)->default('terbuka'); // terbuka, selesai
            $table->string('kunci', 150)->nullable(); // penanda kejadian, supaya webhook ganda tidak membuka masalah baru
            $table->string('alasan', 500);
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keputusan', 30)->nullable();
            $table->string('catatan', 500)->nullable();
            $table->date('tanggal_refund')->nullable();
            $table->foreignId('diselesaikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diselesaikan_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'kunci']);
            $table->index(['status', 'jenis']);
        });

        DB::table('orders')->whereNotNull('penanganan')->orderBy('id')->each(function ($o) {
            $trx = DB::table('midtrans_payments')->where('order_id', $o->id)->value('transaction_id');
            DB::table('masalah_pesanan')->insert([
                'order_id' => $o->id, 'jenis' => $o->penanganan, 'alasan' => $o->penanganan_alasan ?? '-',
                'kunci' => $o->penanganan === 'perlu_refund' && $trx && $o->status_pembayaran !== 'settlement' ? "refund:{$trx}" : null,
                'created_at' => $o->penanganan_at, 'updated_at' => $o->penanganan_at,
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['penanganan']);
            $table->dropColumn(['penanganan', 'penanganan_alasan', 'penanganan_at']);
        });
    }

    /** Hanya masalah yang masih terbuka yang bisa dikembalikan ke kolom lama. */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('penanganan', 30)->nullable()->after('batas_bayar_at')->index();
            $table->string('penanganan_alasan', 255)->nullable()->after('penanganan');
            $table->timestamp('penanganan_at')->nullable()->after('penanganan_alasan');
        });

        DB::table('masalah_pesanan')->where('status', 'terbuka')->whereIn('jenis', ['perlu_refund', 'perlu_admin'])->orderBy('id')
            ->each(fn ($m) => DB::table('orders')->where('id', $m->order_id)->update([
                'penanganan' => $m->jenis, 'penanganan_alasan' => mb_substr($m->alasan, 0, 255), 'penanganan_at' => $m->created_at,
            ]));

        Schema::dropIfExists('masalah_pesanan');
    }
};
