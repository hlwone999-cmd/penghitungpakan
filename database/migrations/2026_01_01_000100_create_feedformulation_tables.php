<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Skema inti FeedFormulation (PRD §6).
 * Kompatibel MySQL 8 / MariaDB 10.6+ dan SQLite (untuk pengujian).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tabel sumber referensi ilmiah (Core Feature 11 & NF-05)
        Schema::create('referensi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('judul');
            $table->string('penulis')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('penerbit')->nullable();
            $table->string('jenis', 30)->default('buku'); // buku, jurnal, sni, database, lainnya
            $table->string('doi')->nullable();
            $table->string('url')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('kategori_bahan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('nutrisi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('satuan', 20);
            // semua | ruminansia | non_ruminansia — mencegah generalisasi lintas spesies
            $table->string('berlaku_untuk', 20)->default('semua');
            $table->string('kelompok', 30)->default('proksimat');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('bahan_pakan', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('nama_latin')->nullable();
            $table->foreignId('kategori_id')->constrained('kategori_bahan')->restrictOnDelete();
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->text('sumber')->nullable();
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('satuan_default', 10)->default('kg');
            $table->string('basis', 2)->default('DM'); // DM (Dry Matter) | AF (As-Fed)
            $table->string('peruntukan', 20)->default('semua'); // semua | ruminansia | non_ruminansia
            $table->decimal('harga', 14, 2)->nullable(); // Rp per kg as-fed
            $table->decimal('maks_saran', 8, 4)->nullable(); // saran batas maksimum penggunaan (% ransum)
            $table->text('deskripsi')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('komposisi_nutrisi_bahan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bahan_id')->constrained('bahan_pakan')->cascadeOnDelete();
            $table->foreignId('nutrisi_id')->constrained('nutrisi')->restrictOnDelete();
            $table->decimal('nilai', 14, 4); // tidak boleh diisi nol untuk data kosong: baris tidak dibuat
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->string('sumber_ref')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->timestamps();
            $table->unique(['bahan_id', 'nutrisi_id']);
        });

        Schema::create('ternak', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis_ternak', 20); // ruminansia | non_ruminansia
            $table->string('spesies')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('fase_produksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ternak_id')->constrained('ternak')->cascadeOnDelete();
            $table->string('nama_fase');
            $table->string('basis', 2)->default('DM'); // basis kebutuhan & formulasi
            $table->string('asumsi')->nullable(); // mis. BB 450 kg, produksi 20 L/hari
            $table->text('deskripsi')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('kebutuhan_nutrisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ternak_id')->constrained('ternak')->cascadeOnDelete();
            $table->foreignId('fase_id')->constrained('fase_produksi')->cascadeOnDelete();
            $table->foreignId('nutrisi_id')->constrained('nutrisi')->restrictOnDelete();
            $table->decimal('min_nilai', 14, 4)->nullable();
            $table->decimal('max_nilai', 14, 4)->nullable();
            $table->foreignId('referensi_id')->nullable()->constrained('referensi')->nullOnDelete();
            $table->string('sumber')->nullable();
            $table->boolean('terverifikasi')->default(false);
            $table->timestamps();
            $table->unique(['fase_id', 'nutrisi_id']);
        });

        Schema::create('formulasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('ternak_id')->constrained('ternak')->restrictOnDelete();
            $table->foreignId('fase_id')->constrained('fase_produksi')->restrictOnDelete();
            $table->string('metode', 10); // LP | TRIAL
            $table->date('tanggal');
            $table->string('basis', 2)->default('DM');
            $table->decimal('total_berat', 14, 4)->default(100); // kg as-fed yang akan dicampur
            $table->decimal('total_biaya', 16, 4)->default(0);
            $table->decimal('biaya_per_kg', 14, 4)->default(0); // Rp/kg as-fed
            $table->decimal('biaya_per_kg_bk', 14, 4)->default(0); // Rp/kg BK
            $table->string('status', 20); // optimal | feasible | infeasible
            $table->string('solver', 30)->nullable();
            $table->json('snapshot_data');
            $table->json('hasil');
            $table->text('catatan')->nullable();
            $table->foreignId('sumber_formulasi_id')->nullable()->constrained('formulasi')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('detail_formulasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulasi_id')->constrained('formulasi')->cascadeOnDelete();
            $table->foreignId('bahan_id')->constrained('bahan_pakan')->restrictOnDelete();
            $table->decimal('persentase', 10, 4); // % pada basis formulasi
            $table->decimal('persentase_af', 10, 4); // % as-fed (untuk pencampuran)
            $table->decimal('persentase_bk', 10, 4); // % bahan kering
            $table->decimal('berat', 14, 4); // kg as-fed
            $table->decimal('min_persen', 10, 4)->nullable();
            $table->decimal('max_persen', 10, 4)->nullable();
            $table->decimal('biaya_per_kg', 14, 4); // harga Rp/kg as-fed
            $table->decimal('total_biaya', 16, 4);
            $table->timestamps();
        });

        Schema::create('perbandingan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama');
            $table->json('formulasi_ids');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('formulasi_id')->nullable()->constrained('formulasi')->cascadeOnDelete();
            $table->foreignId('perbandingan_id')->nullable()->constrained('perbandingan')->cascadeOnDelete();
            $table->string('tipe', 10); // PDF | EXCEL
            $table->string('path_file');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('aksi', 30); // created, updated, deleted, verified, login, export, ...
            $table->string('model_type')->nullable();
            $table->unsignedBigInteger('model_id')->nullable();
            $table->string('deskripsi');
            $table->json('nilai_lama')->nullable();
            $table->json('nilai_baru')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['model_type', 'model_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('institusi')->nullable()->after('email');
            $table->boolean('aktif')->default(true)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['institusi', 'aktif']);
        });
        foreach (['audit_logs', 'laporan', 'perbandingan', 'detail_formulasi', 'formulasi', 'kebutuhan_nutrisi',
            'fase_produksi', 'ternak', 'komposisi_nutrisi_bahan', 'bahan_pakan', 'nutrisi', 'kategori_bahan', 'referensi'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
