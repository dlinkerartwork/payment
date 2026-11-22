# Review pembayaran sebelum merge (Draft PR #1)

## Perlindungan submission_key pada input invalid

`InputPaymentController::submitOnce()` mencatat token di tabel
`payment_submissions` dalam transaksi database yang sama dengan invoice.
Jika pelanggan kosong/tidak ditemukan pada jalur pembayaran normal maupun
prepaid, validasi kini **melempar ValidationException** sehingga transaksi
membatalkan token tersebut. Sebelumnya redirect biasa di tengah transaksi
dapat mengonsumsi token tanpa mencatat pembayaran.

Tes regresi menggunakan hanya SQLite `:memory:`, tidak menyambung ke
router dan tidak membutuhkan database pelanggan production:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentSubmissionRollbackTest.php
php vendor/phpunit/phpunit/phpunit
```

**Batasan:** dua tes ini membuktikan rollback ketika pelanggan kosong;
bukan pembuktian concurrency pada MariaDB, dan belum mencakup semua jalur
validasi formulir. Transaksi pembayaran yang berhasil tetap membutuhkan
pengujian integrasi secara terisolasi, terutama retry bersamaan dan akuntansi
invoice per periode.

## Risiko yang masih terbuka

- `storePayment()` / `storePrepaid()` kini hanya **menjadwalkan**
  update MikroTik dan notifikasi Telegram selama transaksi; callback dijalankan
  setelah transaksi pembayaran berhasil commit. Retry dengan submission key
  sama tidak mengulangi callback, rollback tidak menjalankannya, dan transaksi
  bersarang ditolak sebelum menulis.
- **Risiko tersisa:** perubahan status langganan di DB terjadi sebelum
  sinkronisasi router. Jika write router gagal, status DB dan router tetap
  bisa berbeda. Kegagalan direkam sebagai peringatan ringkas dan tidak
  membatalkan penerimaan kas. Callback ini bersifat best-effort: jika proses
  PHP berhenti setelah commit, pekerjaan eksternal tidak disimpan dalam
  antrean durable. Perlu outbox/retry terkontrol dan verifikasi router nyata
  sebelum production merge.
- Perilaku `updateMikrotik()` perlu ditinjau: jangan menganggap return
  berupa string `success` sebagai verifikasi independen; khususnya jalur
  interaktif pembayaran.
- `submission_key` melindungi retry dengan kunci yang sama, tetapi tidak
  membuktikan dua kunci berbeda berasal dari transaksi yang berbeda.
- Pembayaran prepaid memakai tanggal alokasi tagihan yang dapat berbeda
  dari `received_at`, sehingga laporan dan aturan cutoff harus tetap
  memilih kolom sesuai maknanya.
- Jalur edit/hapus/cetak kuitansi serta konkurensi pada database MariaDB
  perlu diuji sebelum migrasi dipertimbangkan pada production.

PR tetap Draft, cron tanggal 6/16 tetap preview, `--apply` tetap
dikunci. Tidak ada migrasi dijalankan pada DB production.

## Efek samping setelah commit (tahap review selanjutnya)

Implementasi di `InputPaymentController::submitOnce()` menjalankan callback
MikroTik dan dispatch notifikasi **sesudah** `DB::transaction` sukses.
Tidak ada jaringan/router yang diakses selama penulisan invoice, dan
masing-masing callback dibungkus penanganan exception tersendiri. Kegagalan
callback tidak menghapus penerimaan kas yang sudah dicatat.

Perilaku ini **tidak berarti router tersinkron secara terverifikasi**.
`Mikromon::updateMikrotik()` masih memakai API respons teks legacy,
dan sebagian jalur pemanggilnya belum memiliki read-back. Jangan
menggunakan respons teks untuk memutuskan izin cron. Jangan membuka
`--apply` atau merge PR berdasarkan tes simulasi saja.

Tes tanpa router, pada SQLite memory:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentSubmissionRollbackTest.php
php vendor/phpunit/phpunit/phpunit
```

Kasus baru meliputi efek samping setelah commit, rollback, duplikat
submission key, kegagalan satu efek tidak menghalangi efek berikut,
dan penolakan transaksi database bersarang.
