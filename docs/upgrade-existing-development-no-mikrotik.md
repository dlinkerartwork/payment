# Upgrade Payment lama ke branch pengujian (tanpa akses MikroTik)

**Sasaran:** menguji versi baru di server development yang sudah memiliki Payment lama, **tanpa** menghubungi router nyata, tanpa menyentuh data production, serta bisa kembali ke versi lama. Jangan merge Draft PR.

## Prasyarat dan batasan

- Gunakan **salinan DB development** yang sudah disanitasi atau data sintetis. Jangan arahkan konfigurasi baru ke DB production. Usahakan hostname DB lokal/staging privat.
- Buat direktori aplikasi **baru di samping** direktori Payment lama. Jangan langsung menimpa instalasi lama. Simpan `.env`, `APP_KEY`, file upload/storage, serta backup DB lama secara aman di luar web root dan Git.
- **Blok konektivitas ke seluruh alamat router** dari OS/container/VM yang menjalankan aplikasi, termasuk RouterOS API (umum TCP 8728/8729), SSH (22), dan service lain yang mungkin dipakai aplikasi. Idealnya development di jaringan tanpa route ke router. `MIKROTIK_WRITE_ENABLED=false` **bukan sakelar global**; jangan mengandalkannya sebagai satu-satunya pengaman.
- Matikan semua cron `schedule:run`, supervisor queue worker, cron manual, dan proses server lama yang berpotensi memanggil router. Periksa `app/Console/Kernel.php`: selain dua cron billing preview-only, ada job hotspot dan IP address yang masih terjadwal.
- Pastikan PHP/Composer kompatibel dengan Laravel 7 dan `composer.lock`. CI memakai PHP 7.4 untuk tes. Jangan gunakan `composer update` selama upgrade. Jangan gunakan `php artisan key:generate` untuk database/session aplikasi lama.
- Jangan salin kredensial router asli ke environment pengujian. Nonaktifkan juga Telegram/SMTP/webhook dan outbound lain dengan kebijakan egress; jangan mengirim notifikasi pelanggan dari data development.

## A. Inventaris versi lama dan backup (sebelum mengubah apa pun)

Pada server development, catat `git status`, `git branch --show-current`, `git rev-parse HEAD`, `php -v`, `composer --version`, `php artisan --version`, dan `php artisan migrate:status`.

Backup di luar web root:
- Database development lama (contoh `mysqldump --single-transaction --routines --triggers --no-tablespaces -u <DB_USER> -p <DB_NAME> > /secure-backup/payment-dev-before-upgrade.sql`).
- `.env` dan seluruh `storage/app` yang penting.
- Commit/tag atau arsip source code lama (jangan masukkan file rahasia ke Git).

Verifikasi backup dapat dibaca sebelum melanjutkan. Jangan membagikan hasil `.env`, dump DB, atau identitas pelanggan dalam chat.

## B. Buat instalasi baru side-by-side

Contoh *Linux* dengan placeholder (ubah path sesuai server):

```bash
cd /srv/www
git clone --branch fix/payment-invoice-idempotency-20261112 --single-branch <PRIVATE_REPO_URL> payment-upgrade-test
cd payment-upgrade-test
git rev-parse HEAD
composer install --no-interaction --prefer-dist --no-progress
```

Jika repository lama sudah ada dan ingin memakai `git worktree`, gunakan direktori worktree **terpisah** setelah memastikan tidak ada perubahan lokal yang belum disimpan. Jangan `git reset --hard` pada Payment lama.

Buat `.env` tersendiri (jangan commit) dengan nilai minimal berikut, lalu sesuaikan hanya koneksi database tiruan:

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://payment-upgrade-test.local
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=payment_test
DB_USERNAME=<LOCAL_DB_TEST_USER>
DB_PASSWORD=<LOCAL_DB_TEST_PASSWORD>
MIKROTIK_WRITE_ENABLED=false
QUEUE_CONNECTION=sync
```

**Wajib:** database bernama tepat `payment_test` agar opt-out MikroTik di `InputPaymentController` bekerja. Pertahankan `APP_KEY` yang sesuai salinan environment lama bila diperlukan untuk membuka data terenkripsi; jangan jalankan `key:generate` tanpa penilaian dampak. `APP_ENV=local` saja atau `MIKROTIK_WRITE_ENABLED=false` saja **tidak cukup**.

Jangan pernah memberi akun DB testing akses tulis ke DB production. Idealnya gunakan DB user khusus dengan izin hanya untuk `payment_test`.

## C. Kloning dan pemeriksaan DB

Kloning hanya DB development lama yang aman ke **DB terpisah** bernama `payment_test`. Jangan mengubah database lama; jangan menyalin data customer production tanpa sanitasi dan izin.

Lakukan pemeriksaan read-only:

```bash
php artisan config:clear
php artisan migrate:status
```

Periksa tabel `invoice`, `customer`, `langganan`, `settings` (jika ada), lalu pastikan kolom migrasi berikut **belum** diterapkan sebelum menjalankannya. Periksa data lama secara internal dan jumlah baris sebelum/akhir untuk rekonsiliasi.

Tiga migrasi yang diperlukan kode pembayaran baru:

1. `2026_11_12_000001_create_payment_submissions_table.php` (tabel `payment_submissions`).
2. `2026_11_16_000001_add_payment_timing_to_invoice_table.php` (kolom nullable `invoice.received_at` dan `invoice.billing_period`; **tidak boleh** mengarang tanggal terima historis).
3. `2026_11_23_000001_create_payment_effect_outbox_table.php` (tabel `payment_effect_outbox`).

Pada `payment_test` **saja**, sesudah backup/cek `migrate:status`, jalankan satu per satu:

```bash
php artisan migrate --path=database/migrations/2026_11_12_000001_create_payment_submissions_table.php
php artisan migrate --path=database/migrations/2026_11_16_000001_add_payment_timing_to_invoice_table.php
php artisan migrate --path=database/migrations/2026_11_23_000001_create_payment_effect_outbox_table.php
php artisan migrate:status
```

**Jangan jalankan `php artisan migrate` tanpa `--path`** di database lama; migrasi lain yang pending belum ditinjau. Bila nama tabel/kolom sudah ada tetapi `migrate:status` berkata pending, **stop** dan rekonsiliasi skema; jangan memaksa migrasi/rollback.

Untuk migrasi pertama kali, jika aplikasi baru belum bisa berjalan karena table missing, itu *fail-closed* yang memang dirancang. Jangan mencoba pembayaran sebelum ketiga migrasi selesai pada DB tiruan.

## D. Pengujian tanpa router

1. Konfirmasi dengan admin jaringan bahwa route/egress ke MikroTik dan internet outbound yang sensitif **benar-benar tertutup** untuk runtime PHP, worker, dan container. Tidak perlu mencoba koneksi ke perangkat nyata sebagai bukti; gunakan kebijakan firewall/routing dan log firewall internal.
2. Jangan aktifkan scheduler ataupun worker; `app/Console/Kernel.php` memuat job jaringan lain di samping cron billing preview-only.
3. Mulai aplikasi baru di virtual host **terpisah**, tanpa mengubah virtual host Payment lama. Aktifkan akses hanya untuk tester, bukan pelanggan.
4. Uji di DB `payment_test`: login dan daftar customer, invoice historis, pembayaran normal satu/multi layanan, prepaid, partial, input tidak valid, double submit, kuitansi/history/laporan. Gunakan pelanggan sintetis saja.
5. Untuk tes PHP unit/feature, gunakan SQLite `:memory:`, **bukan** DB `payment_test`:
   ```bash
   php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentOutboxMigrationTest.php
   php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentSubmissionRollbackTest.php
   php vendor/phpunit/phpunit/phpunit
   ```
6. Jalankan `php artisan payment:outbox-audit` dan `php artisan payment:outbox-audit --older-than-minutes=60` **hanya setelah** migrasi berhasil di DB testing. Audit read-only, tidak mengirim router/retry.
7. Catat jumlah invoice/total pembayaran sebelum/sesudah tiap skenario; uji retry dengan token sama tanpa invoice duplikat. Pemeriksaan sukses dari PHPUnit bukan bukti integrasi MariaDB lulus.

## E. Kriteria lulus dan rollback

Lulus hanya jika: DB lama tetap utuh, 3 migrasi berhasil pada clone, kode baru menjalankan seluruh skenario finansial dengan akurat, tidak ada koneksi outbound ke MikroTik, outbox audit tidak menunjukkan operasi router tak terduga, dan semua tes serta review selisih invoice berhasil.

Rollback **paling aman**: matikan virtual host aplikasi uji, hentikan worker/cron, dan gunakan Payment lama dengan **database development lama** yang tidak pernah disentuh. Jangan otomatis `migrate:rollback` pada DB bersama: dapat membuang `payment_submissions`, `payment_effect_outbox`, atau kolom timing dan menghilangkan data hasil pengujian.

Jika rollback dilakukan pada DB tiruan, buang/rebuild salinan `payment_test` dari backup yang sudah diverifikasi; simpan artefak diagnosis tanpa data pelanggan. Jangan menganggap rollback source cukup bila migrasi sudah mengubah DB.

## Pengaman yang TIDAK boleh dicabut

- `setstatus:cron --apply` dan `payment:check --apply` tetap terkunci; **hanya preview**.
- `payment:outbox-audit` tidak melakukan retry.
- Outbox `pending` / `in_progress_unverified` bukan tanda aman untuk menjalankan ulang router.
- Jangan merge Draft PR atau deploy production hanya berdasarkan lulusnya tes development.
