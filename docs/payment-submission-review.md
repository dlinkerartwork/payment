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

## Tahap audit outbox durable, tanpa replay otomatis

Migrasi `2026_11_23_000001_create_payment_effect_outbox_table.php`
menambahkan `payment_effect_outbox`. Setiap efek yang akan dijalankan
oleh pembayaran mencatat `submission_key`, jenis efek, ID internal target,
dan status, **dalam transaksi invoice yang sama**. Informasi seperti
`cust_id`, nama, username, IP, komentar router, atau kredensial tidak
disimpan di outbox. Kombinasi submission key, jenis efek, dan target
dibatasi unique agar satu permintaan tidak menjadwalkan target sama
dua kali (misalnya beberapa baris prepaid).

Setelah commit, callback lama masih mengupayakan sinkronisasi dan menandai:

- `pending`: rencana sudah tersimpan tetapi tidak ada hasil callback;
  bisa berarti proses PHP terhenti setelah commit, atau callback belum
  dieksekusi. **Tidak otomatis diretry**.
- `attempted_unverified`: jalur MikroTik mengembalikan teks sukses
  legacy, **belum bukti read-back**.
- `dispatched_unverified`: job Telegram sudah didispatch, **belum
  bukti terkirim/diterima**.
- `needs_review`: respons operasi bermasalah atau exception.

Command **read-only** yang hanya mencetak agregat tanpa target pribadi:

```powershell
php artisan payment:outbox-audit
```

Command tidak menghubungi MikroTik, Telegram, atau mengeksekusi ulang
efek apa pun. Outbox **bukan worker retry otomatis**; semua `pending`
dan `needs_review` perlu keputusan operator berdasarkan kondisi terkini.
Jangan mengulang operasi router berdasarkan status outbox saja.

**Penting:** migrasi tabel baru wajib tersedia sebelum kode pembayaran
yang memanggil outbox diaktifkan. Jangan jalankan migrasi production
tanpa backup, tinjauan skema, dan prosedur deployment yang disetujui.

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentEffectOutboxTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentSubmissionRollbackTest.php
php vendor/phpunit/phpunit/phpunit
```

**Batasan:** callback tetap berjalan in-process setelah commit, bukan
worker durable. Status pending tidak cukup untuk memutuskan apakah
router pernah diubah, sehingga tidak boleh direplay otomatis; temuan
status ini hanya dapat diaudit secara agregat. Review dan tes pada MariaDB
staging diperlukan sebelum merge. Cron tanggal 6/16 tetap preview-only
dan `--apply` tetap terkunci.

## Pengaman klaim sebelum operasi eksternal

Setelah commit, setiap efek terlebih dahulu memanggil
`PaymentEffectOutbox::claim()` untuk memindahkan satu entri
`pending` menjadi `in_progress_unverified` melalui update
bersyarat. Hanya satu pemanggil yang boleh berhasil mengklaim
entri tersebut. Jika klaim gagal, operasi router atau Telegram
**tidak dijalankan**.

Status `in_progress_unverified` berarti proses telah mengklaim
pekerjaan tetapi belum menyelesaikan pencatatan hasilnya; mungkin
belum menghubungi perangkat, sedang berjalan, atau sudah
mengubah perangkat lalu crash. Audit `payment:outbox-audit`
menampilkan agregat kategori ini tanpa membocorkan identitas.
**Jangan otomatis mengulanginya.**

Setelah pemanggilan selesai, hanya entri
`in_progress_unverified` boleh berpindah ke
`attempted_unverified`, `dispatched_unverified` atau
`needs_review`. Status akhir tidak bisa diklaim lagi.
Tes regresi menutup skenario klaim ganda, finalisasi tanpa
klaim, dan crash yang menyisakan status tidak pasti.

Pencatatan ini bukan bukti keberhasilan router dan bukan
rekonsiliasi otomatis. Tidak ada worker, scheduled retry,
atau perubahan pada kunci `--apply`.

## Rekonsiliasi manual berdasarkan umur outbox

Gunakan laporan agregat read-only dengan batas umur (default 30 menit):

```powershell
php artisan payment:outbox-audit
php artisan payment:outbox-audit --older-than-minutes=60
```

`LEBIH_TUA` menghitung entri yang *dibuat* sebelum ambang waktu,
termasuk yang kemudian diklaim, bukan durasi aktual pemanggilan router.
Laporan memisahkan `router_activate` dan `telegram_notice` menurut
status dan mencetak `JUMLAH_REVIEW_MANUAL`. Ini indikator prioritas
pemeriksaan, **bukan bukti gagal, bukti berhasil, atau izin retry**.
Laporan tidak menampilkan `submission_key`, ID langganan, username,
IP, nomor router, atau data pribadi.

Prosedur operator:
1. Catat waktu audit, periode, serta jumlah setiap status dalam tiket
   operasional **tanpa** melampirkan daftar identitas dari laporan ini.
2. Jika ada `in_progress_unverified`, jangan mengirim ulang perintah
   router: respons mungkin hilang setelah perangkat sebenarnya berubah.
3. Periksa sumber kebenaran pembayaran dan status router secara
   terpisah melalui prosedur akses berwenang, di luar command ini.
4. Eskalasi selisih ke petugas berwenang; jangan mengubah status hanya
   karena catatan `pending` atau `needs_review`.
5. Jangan mengaktifkan `--apply`, worker retry, atau migration production
   sebelum review deployment dan pengujian staging terpisah.

Tes SQLite `:memory:`:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentEffectOutboxTest.php
php vendor/phpunit/phpunit/phpunit
```

Command hanya membaca agregat dan tetap mengembalikan exit 0 untuk
hasil audit valid meski ada item lama; **exit 0 bukan persetujuan
eksekusi router**. Parameter umur invalid mengembalikan exit 1.

## Ketika payment:outbox-audit melaporkan tabel belum dimigrasi

Pesan ini adalah **fail closed**: tidak ada efek router atau perubahan data.
Jangan menganggap command perlu menjalankan migrasi otomatis. Periksa dulu
status dengan `php artisan migrate:status` pada koneksi yang Anda yakini
aman. Jangan kirim nilai file `.env` atau kredensial ke diskusi review.

Validasi skema migrasi sekarang dapat dilakukan tanpa database aplikasi:

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentOutboxMigrationTest.php
php vendor/phpunit/phpunit/phpunit
```

Tes memanggil kelas migrasi secara langsung pada SQLite `:memory:`,
memverifikasi kolom, alur record/claim/mark, rollback skema, dan
respons aman saat tabel belum tersedia. Tes ini **tidak** menjalankan
`php artisan migrate` pada koneksi development atau production.

Perlu dipahami: lulusnya tes SQLite **bukan** bukti kompatibilitas migrasi
pada MariaDB production. Sebelum deployment, siapkan staging MariaDB
terisolasi, review indeks dan backup, serta rencana rollback. Jangan
menjalankan migrasi production hanya karena audit mengembalikan pesan
tabel belum tersedia.

## Preflight skema pembayaran, sebelum mengubah data

Input pembayaran biasa dan prepaid sekarang melakukan pengecekan
**read-only** terhadap tabel `payment_submissions`,
`payment_effect_outbox`, serta kolom `received_at` dan
`billing_period` pada `invoice` sebelum memulai transaksi.
Jika tabel/kolom migrasi belum ada, permintaan ditolak dengan pesan
generik; submission key, invoice, dan pekerjaan router tidak ditulis.

Pemeriksaan ini mencegah *partial deployment* yang diketahui gagal
pada outbox, namun tidak menggantikan uji kompatibilitas MariaDB,
verifikasi database tujuan, backup, dan migrasi staging yang disetujui.
Tidak ada migrasi dijalankan otomatis.

```powershell
php vendor/phpunit/phpunit/phpunit tests/Feature/PaymentSubmissionRollbackTest.php
php vendor/phpunit/phpunit/phpunit
```

Tes regresi memastikan tabel outbox yang hilang dan kolom timing
invoice yang hilang menggagalkan input sebelum efek apa pun dibuat.
