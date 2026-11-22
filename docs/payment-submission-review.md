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

- `storePayment()` / `storePrepaid()` masih dapat melakukan pemanggilan
  `updateMikrotik()` di dalam transaksi pembayaran. Jika router berhasil
  tetapi transaksi DB kemudian rollback, status kedua sistem dapat berbeda.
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
