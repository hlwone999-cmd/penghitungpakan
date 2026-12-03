# FeedFormulation — Sistem Formulasi Ransum Presisi

Aplikasi web formulasi ransum untuk **ruminansia** (sapi perah, sapi potong) dan **non-ruminansia** (ayam petelur, ayam broiler).
Dibuat untuk Praktikum Manajemen Nutrisi Presisi, Universitas Brawijaya, oleh Kelompok 7.

Aplikasi ini punya dua metode:

1. **Linear Programming (LP).** Mencari ransum termurah yang memenuhi semua batas nutrisi dan batas pemakaian bahan. Hitungannya dikerjakan oleh solver eksternal `lp_solve`. Kalau `lp_solve` tidak terpasang, aplikasi memakai simplex dua-fase dalam PHP.
2. **Trial & Error interaktif.** Ini versi yang lebih maju dari P3UB. Proporsi bahan diatur dengan slider, dan nutrisi, biaya serta grafik langsung diperbarui. Ada juga fitur kunci bahan, penyeimbang otomatis, saran perbaikan, dan salin dari hasil LP.

## Stack

Laravel 12 (PHP 8.2+) · MySQL/MariaDB atau SQLite · Blade · Tailwind CSS · Alpine.js · Chart.js · Spatie Permission · DomPDF · Laravel Excel · lp_solve 5.5 (lewat `symfony/process`).

> PRD meminta Laravel 11. Kami memakai Laravel 12 karena Laravel 11 punya *security advisory* yang masih terbuka. API-nya kompatibel.

## Pemetaan kebutuhan PRD ke fitur

| Kode | Kebutuhan | Implementasi |
|---|---|---|
| R-01 | Login dan 3 peran (admin, nutrisionis, mahasiswa) | Breeze + Spatie Permission (10 izin), `RolePermissionSeeder`, menu Admin → Pengguna / Peran |
| R-02 | Database bahan pakan (min. 20 bahan, 10+ nutrisi, sumber, tahun, basis) | 87 bahan (28 referensi NRC/Feedipedia/Hartadi + 59 dari P3UB), 32 nutrisi, 6 kategori (hijauan, energi, protein, mineral, asam amino, tambahan). Sumber dan sitasi ada di menu **Referensi** |
| R-03 | Penanda data belum diverifikasi; nilai kosong tidak diisi 0 | Badge "belum diverifikasi", tombol Verifikasi dan verifikasi massal. Nilai kosong disimpan sebagai `NULL` dan diberi peringatan "data tidak lengkap" |
| R-04 | Ternak, fase produksi, kebutuhan nutrisi min/max | Menu **Ternak** berisi 4 ternak dan 11 fase, masing-masing dengan basis (AF/BK) dan asumsi |
| R-05 | Optimasi LP biaya minimum, status, slack/surplus | `LpFormulator`, `LpSolveCliSolver`, `SimplexSolver`. Untuk kasus *infeasible* ada diagnosis model elastis. Model `.lp` bisa diunduh |
| R-06 | Trial & Error real-time | Workspace tab "Trial & Error" (`resources/js/workspace.js`) |
| R-07 | Konversi As-Fed ⇄ Bahan Kering | `BasisConverter`. Komposisi ditampilkan dalam kedua basis |
| R-08 | Perbandingan LP vs Trial | Menu **Perbandingan** (2–4 formulasi: nutrisi, biaya, termurah) |
| R-09 | Snapshot JSON untuk reprodusibilitas | `SnapshotBuilder`. Hitung ulang hanya membaca snapshot, ada tombol "Reproduksi", dan snapshot bisa diunduh |
| R-10 | Ekspor PDF/Excel dengan grafik dan timestamp | `LaporanController`. File diarsipkan di menu **Laporan** |
| R-11 | Audit log | Trait `Auditable` dan menu Admin → Audit Log |
| R-12 | Riwayat formulasi | Menu **Formulasi** (filter, salin sebagai template, hapus) |
| NF-01 | Keamanan | CSRF, bcrypt, validasi server-side, policy, middleware akun aktif |
| NF-02 | Ketelitian 4 desimal | `decimal(14,4)`, `config/feedformulation.php` → `presisi`. Hasil `lp_solve` dipoles dengan eliminasi Gauss-Jordan pada basis optimal |
| NF-03 | Tanpa generalisasi lintas spesies | Atribut `peruntukan` pada bahan dan `berlaku_untuk` pada nutrisi. Kombinasi yang salah ditolak di server |
| NF-04 | Pengujian | 66 test: unit, integrasi solver, feature/UAT alur, impor P3UB |

## Model Linear Programming

Variabel x<sub>i</sub> adalah persentase bahan i dalam ransum, pada basis formulasi (AF atau BK).

```
min   Σ (harga_i / 100) · x_i                      harga pada basis formulasi
s.t.  Σ x_i = 100                                   (TOTAL)
      Σ n_ij · x_i ≥ 100 · min_j                     untuk tiap nutrisi j
      Σ n_ij · x_i ≤ 100 · max_j
      min_i ≤ x_i ≤ max_i                            batas pemakaian bahan
      Σ x_i (L/BK_i − 1) ≤ 0                         batas BK ransum (basis BK, linear)
```

- Harga basis BK dihitung sebagai `harga_AF × 100 / BK`. Nutrisi basis BK dihitung sebagai `AF × 100 / BK`.
- Toleransi relatif yang dipakai adalah `1e-6 × max(1, |batas|)`.
- Kalau model *infeasible*, aplikasi menjalankan model elastis. Hasilnya menunjukkan kendala mana yang paling banyak dilanggar, beserta komposisi terdekat.

## Instalasi

Yang dibutuhkan: PHP 8.2+ (ekstensi `pdo_mysql`/`pdo_sqlite`, `gd`, `zip`, `mbstring`) dan Composer.
Node.js hanya diperlukan kalau ingin mengubah tampilan, karena aset hasil build sudah ada di `public/build`.

```bash
git clone <repo> && cd penghitungpakan
composer install
cp .env.example .env
php artisan key:generate
```

### Opsi A: SQLite (paling cepat)

```bash
touch database/database.sqlite        # Windows: type nul > database\database.sqlite
# di .env: DB_CONNECTION=sqlite
php artisan migrate --seed
php artisan serve
```

### Opsi B: XAMPP / MySQL

1. Buat database `feedformulation` di phpMyAdmin.
2. Atur `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=feedformulation
   DB_USERNAME=root
   DB_PASSWORD=
   ```
3. Jalankan `php artisan migrate --seed`, lalu `php artisan serve`.

Setelah itu buka http://127.0.0.1:8000.

### Memasang lp_solve (disarankan)

- **Linux:** `sudo apt install lp-solve`
- **Windows:** unduh `lp_solve_5.5_exe_win64.zip` dari https://sourceforge.net/projects/lpsolve/, ekstrak, lalu isi `.env` dengan `LP_SOLVE_PATH=C:\lp_solve\lp_solve.exe`.
- **macOS:** `brew install lp_solve`

Pilih solver lewat `LP_SOLVER=auto|lp_solve|native` di `.env`. Nilai `auto` memakai lp_solve kalau tersedia, dan simplex PHP kalau tidak.

Untuk mengubah tampilan: `npm install && npm run build` (atau `npm run dev`).

## Data P3UB

Data dari lembar kerja **P3UB** (Program Penyusunan Pakan Unggas, Fapet UB) sudah ikut ter-*seed*:

- **59 bahan pakan** dengan kode `P3-…`, nama berakhiran "(P3UB)", basis as-fed, khusus non-ruminansia. Masing-masing punya harga dan hingga 24 nutrisi: EM, PK, LK, SK, Ca, P, Na, K, Cl, Mn, Zn, dan 13 asam amino.
- **25 fase kebutuhan unggas**, yaitu ayam pedaging (masuk ke Ayam Broiler), ayam petelur, pejantan, kalkun, angsa, itik, puyuh, buras dan aduan. Rentang "a-b" disimpan sebagai min–maks, angka tunggal sebagai minimum.

Aturan saat impor:
- Angka 0 pada bahan organik dianggap data tidak tersedia. P3UB memakai 0 untuk sel yang tidak diketahui, misalnya P pada gandum.
- Angka 0 pada minyak, gula, mineral dan asam amino sintetis tetap disimpan sebagai 0, karena memang bermakna.
- P3UB tidak memuat BK. BK diisi nilai tipikal sebagai **perkiraan** dan diberi keterangan. Nilai ini tidak memengaruhi formulasi basis as-fed.
- Ada dua koreksi yang terdokumentasi:
  - Asam amino Minyak Kelapa diubah menjadi 0, karena PK-nya 0 dan nilainya tampak salah salin.
  - Mn pada MnSO₄·H₂O ditulis 36,4 di kolom ppm. Nilai itu sebenarnya persen, jadi dikonversi ke ppm.

Untuk mengimpor file P3UB lain (yang sudah diperbarui):
- Lewat aplikasi: menu **Bahan Pakan → Impor P3UB**, khusus admin dan nutrisionis.
- Lewat CLI: `php artisan pakan:impor-p3ub file.xlsm`.
- Untuk memperbarui data seed: `php artisan pakan:impor-p3ub file.xlsm --json=database/data/p3ub.json`.

Impor ulang akan memperbarui data yang sama, bukan membuat duplikat.

## Akun demo

| Peran | Email | Password |
|---|---|---|
| Admin | admin@feedformulation.test | password |
| Nutrisionis | nutrisionis@feedformulation.test | password |
| Mahasiswa | mahasiswa@feedformulation.test | password |

Ganti password ini sebelum aplikasi dipakai di luar lingkungan praktikum.

## Alur verifikasi data (penting)

Nilai nutrisi bahan dan kebutuhan ternak di seeder diisi mengacu pada NRC (1994, 2000, 2001), Feedipedia, Hartadi dkk. (1997) dan SNI 3929:2006.
Semua nilai itu **sengaja ditandai "belum diverifikasi"**. Sebelum dipresentasikan, kelompok perlu melakukan langkah berikut:

1. Login sebagai nutrisionis atau admin.
2. Buka **Bahan Pakan**, lalu cocokkan setiap nilai dengan tabel di sumber aslinya (tahun, basis AF/BK, satuan).
3. Koreksi nilai yang berbeda, lalu klik **Verifikasi**. Verifikasi massal juga tersedia.
4. Lakukan hal yang sama untuk kebutuhan nutrisi di menu **Ternak**.

Harga bahan adalah estimasi kasar dan sebaiknya diganti dengan harga pasar setempat.

## Menjalankan test

```bash
php artisan test
```

Test integrasi solver dilewati otomatis kalau `lp_solve` tidak terpasang.

## Struktur penting

```
app/Services/LpFormulator.php          model LP, diagnosis infeasible
app/Services/LP/LpSolveCliSolver.php   lp_solve CLI + polishing basis
app/Services/LP/SimplexSolver.php      fallback simplex dua-fase
app/Services/NutritionCalculator.php   perhitungan nutrisi & biaya (dari snapshot)
app/Services/SnapshotBuilder.php       snapshot JSON reprodusibel
app/Services/BasisConverter.php        konversi AF ⇄ BK
app/Services/Import/P3ubImporter.php   impor lembar kerja P3UB (.xlsm)
database/data/p3ub.json                data P3UB hasil ekstraksi (untuk seeder)
resources/js/workspace.js              workspace LP + Trial & Error
database/seeders/                      data bahan, nutrisi, ternak, referensi
```
