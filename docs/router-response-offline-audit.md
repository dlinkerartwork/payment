# Audit sampel RouterOS secara offline

Dua command ini hanya membaca/menulis file di komputer lokal, tidak menghubungi MikroTik,
tidak mengakses database aplikasi, dan tidak mengubah status pelanggan.

## 1. Validasi contoh sintetis bawaan

```powershell
php artisan router:audit-response tests/fixtures/router-response-sanitized.json
```

Semua kategori seharusnya menunjukkan FORMAT_OK.

## 2. Audit sampel lokal (opsional)

Jika Anda punya file JSON respons yang sudah diperoleh melalui prosedur read-only
yang disetujui, simpan di **luar repository**. Jangan masukkan password, token,
IP privat, MAC, nama atau identitas pelanggan ke chat, GitHub, atau hasil issue.

Struktur input:
```json
{
  "ftth": [{".id":"*A","comment":"00001 SAMPLE","disabled":"false"}],
  "pppoe": [{".id":"*B","comment":"00002 SAMPLE","profile":"isolir"}],
  "binding": [{".id":"*C","comment":"00003 SAMPLE","disabled":"true"}],
  "userman": [{"username":"SAMPLE-USER","disabled":"no"}]
}
```

Sanitasi data lokal terlebih dahulu ke file baru, misalnya:
```powershell
php artisan router:sanitize-response "C:\temp\router-raw.json" "C:\temp\router-safe.json"
php artisan router:audit-response "C:\temp\router-safe.json"
```

Command sanitizer:
- hanya mempertahankan field yang dibutuhkan auditor
- mengganti RouterOS .id dan username dengan alias sintetis konsisten
- membuang field lainnya
- **mengganti komentar seluruhnya**, bukan mempertahankan format aslinya
- menolak menimpa file tujuan yang sudah ada

**Batasan:** hasil FORMAT_OK pada file sintetis hanya memvalidasi struktur sampel.
Format komentar yang sebenarnya (termasuk batas token cust_id), perilaku User Manager,
dan keadaan router nyata **tidak** dibuktikan dengan sanitasi ini.
Lakukan pemeriksaan komentar asli secara **lokal tanpa membagikan kontennya**,
dan jangan membuka cron --apply berdasarkan hasil audit struktur.

Kredensial RouterOS dan data pelanggan tidak boleh dimasukkan ke repository
atau chat. Setelah verifikasi lokal selesai, hapus file mentah sesuai kebijakan
penyimpanan data organisasi Anda.

## 3. Audit kecocokan komentar pelanggan (offline, file rahasia lokal)

**Penting:** berbeda dari auditor struktur, pemeriksaan ini memerlukan komentar router
dan `cust_id` **asli** di komputer lokal. Jangan jalankan pada file hasil
`router:sanitize-response` karena komentar hasil sanitasi tidak lagi
mencerminkan token asli.

Contoh aman untuk memahami format adalah fixture buatan:

```powershell
php artisan router:audit-comments tests/fixtures/router-comment-audit-synthetic.json
php vendor/phpunit/phpunit/phpunit tests/Unit/RouterCommentIdentityAuditTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/RouterCommentAuditCommandTest.php
```

Format input (hanya disimpan lokal, **tidak** di-commit):

```json
{
  "ftth": [{".id": "*A", "comment": "00499 SAMPLE"}],
  "pppoe": [{".id": "*B", "comment": "00500 SAMPLE"}],
  "binding": [{".id": "*C", "comment": "00600 SAMPLE"}],
  "targets": {
    "ftth": ["00499"],
    "pppoe": ["00500"],
    "binding": ["00600"]
  }
}
```

`targets` adalah daftar `cust_id` yang **sudah diverifikasi secara lokal**
untuk masing-masing layanan, bukan hasil inferensi dari komentar router.
Command tidak mengakses database untuk mengambilnya. Sampel fixture tidak berisi
identitas asli. File JSON lokal harus dikumpulkan melalui mekanisme read-only
yang disetujui di lingkungan Anda; jangan menaruh data asli di direktori Git.

Output hanya ringkasan: cocok unik, hilang, ambigu, field invalid, dan target
ganda. Kode hasil `LOLOS_FORMAT` **tidak menjamin** bahwa angka dalam komentar
merujuk kepada pelanggan yang dimaksud secara semantik (mis. komentar dengan
beberapa angka untuk keperluan lain), atau bahwa data langganan terverifikasi.
Selalu gunakan audit manusia untuk sampel ambigu sebelum mempertimbangkan
perubahan status router. Command ini tidak mengakses router maupun database
dan tidak membuka `--apply`.

## 4. Pemeriksaan identitas lintas-layanan

`router:audit-comments` juga menghitung:
- `id_lintas_layanan`: jumlah `cust_id` unik yang terdapat pada target
  lebih dari satu kategori (FTTH/PPPoE/BINDING)
- `target_terdampak`: jumlah kategori-target terdampak, bukan jumlah
  baris router
- `IDENTITAS_ROUTER_GANDA` dalam sebuah kategori dapat menyebabkan entri
  yang sebelumnya terhitung cocok menjadi ambigu jika satu `.id` berulang

Jika target pelanggan yang sama muncul di layanan berbeda, hasilnya
`PERLU_REVIEW` dan exit code 1. **Ini bukan bukti kesalahan**: pelanggan
memang mungkin berlangganan beberapa layanan, dan `.id` pada router berbeda
tidak boleh diasumsikan berada dalam namespace yang sama. Pemeriksaan manual
diperlukan untuk memastikan kepemilikan tiap layanan dan target operasi.
Contoh:
```powershell
php artisan router:audit-comments tests/fixtures/router-comment-audit-synthetic.json
```

Seluruh audit bekerja pada file lokal saja; tidak ada koneksi router, query
database, atau perubahan `--apply`.

## 5. Laporan kesiapan isolir (ringkasan offline)

Command `billing:readiness` menggabungkan **ringkasan tanpa identitas
pelanggan**: jumlah kandidat dan pengecualian dari preview pembayaran, hasil
`router:audit-response`, dan hasil `router:audit-comments`. Command tidak
mengambil data langsung dari DB/router dan tidak mencoba menghubungkan catatan
pelanggan dengan entri router. Dengan demikian, hasil ini hanya checklist
untuk pemeriksaan manusia, bukan bukti kelayakan otomatis.

Gunakan contoh ringkasan sintetis yang sudah tersedia:

```powershell
php artisan billing:readiness tests/fixtures/billing-readiness-synthetic.json
php vendor/phpunit/phpunit/phpunit tests/Unit/BillingReadinessReportTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/BillingReadinessCommandTest.php
```

Hasil **selalu** `KEPUTUSAN=BLOCKED | apply_allowed=NO` dan exit code 1,
bahkan ketika seluruh angka fixture sintetis tampak valid. Ini disengaja agar
command tidak dapat digunakan sebagai izin untuk menjalankan cron isolir.

Format ringkasan lihat `tests/fixtures/billing-readiness-synthetic.json`.
Nilai `billing.uncertain`, `invalid`, `missing_router_data`, dan
`shared_cust_id` adalah hitungan pengecualian dan **tidak boleh disimpulkan
menjadi pelanggan yang boleh diputus**. Ringkasan router harus dibuat dari
pemeriksaan yang relevan pada waktu yang sama; tidak otomatis dipasangkan
ke kandidat pembayaran. Jangan memasukkan komentar router, `cust_id`, IP,
username, nomor nota, password, atau informasi pribadi ke file ringkasan.

Scheduler tanggal 6/16 tetap `--preview`, dan `--apply` tetap terkunci
terlepas dari laporan kesiapan.

## 6. Konsistensi waktu snapshot pembayaran dan router (offline)

Ringkasan `billing:readiness` sekarang mensyaratkan metadata `snapshot`
di tiga bagian: `billing`, `router_structure`, dan `router_identity`.
Contoh bagian metadata:

```json
"snapshot": {
  "collection_id": "SYNTHETIC_202612_01",
  "period": "2026-12",
  "captured_at": "2026-12-16T01:10:00+07:00"
}
```

`collection_id` wajib sama pada ketiga bagian; `period` wajib cocok
dengan `billing.period`; setiap `captured_at` harus menyertakan zona waktu
(`Z` atau `+07:00`) dan rentang timestamp ketiga bagian maksimum 300 detik
setelah dikonversi ke waktu absolut. Timestamp yang hilang, tanggal invalid,
periode atau koleksi tidak sama menghasilkan `PENAHAN=SNAPSHOT_...`.

Metadata dibuat secara manual untuk ringkasan sintetis atau sumber audit
yang sudah diperiksa di komputer lokal. **Tidak ada pengambilan data otomatis**;
label koleksi dan timestamp adalah deklarasi yang bisa keliru atau dipalsukan.
Kecocokan metadata tidak membuktikan snapshot router benar-benar tersedia,
lengkap, milik pelanggan yang tepat, maupun diperoleh pada waktu tersebut.
Periksa hasil di komputer yang berwenang, jangan taruh data pribadi ke Git.

Uji pengaman:

```powershell
php artisan billing:readiness tests/fixtures/billing-readiness-synthetic.json
php vendor/phpunit/phpunit/phpunit tests/Unit/BillingReadinessReportTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/BillingReadinessCommandTest.php
```

**Keputusan tetap BLOCKED, exit code 1, dan --apply tidak pernah dibuka.**

## 7. Konsistensi manifest kandidat pembayaran versus target router

Gunakan `billing:audit-router-targets` untuk membandingkan dua daftar yang
**disiapkan dan diperiksa secara independen di komputer lokal**. Command ini
TIDAK membuka DB maupun koneksi router. Kedua daftar tidak boleh disusun hanya
dengan menyalin satu daftar ke daftar lainnya karena hasil akan tampak cocok
tanpa benar-benar membuktikan pemetaan identitas.

```powershell
php artisan billing:audit-router-targets tests/fixtures/billing-router-targets-synthetic.json
php vendor/phpunit/phpunit/phpunit tests/Unit/BillingRouterTargetAuditTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/BillingRouterTargetAuditCommandTest.php
```

Struktur JSON lokal:
```json
{
  "billing_targets": {
    "ftth": ["00499"],
    "pppoe": ["00500"],
    "binding": ["00600"],
    "userman": ["DEMO-USER"]
  },
  "router_targets": {
    "ftth": ["00499"],
    "pppoe": ["00500"],
    "binding": ["00600"],
    "userman": ["DEMO-USER"]
  }
}
```

Gunakan string untuk seluruh ID pelanggan guna mempertahankan nol awal.
Untuk `userman`, kedua daftar memuat **username**, bukan `cust_id`.
Username dicocokkan persis (case-sensitive). Manifest harus disimpan **di
luar Git/repository**, tidak boleh diunggah atau dibagikan karena dapat
memuat data pelanggan. Command hanya mencetak angka agregat per layanan.

Auditor menolak nilai tidak valid, target ganda, target hilang, target
tambahan, perpindahan kategori layanan, dan semua kategori kosong.
Kecocokan daftar adalah `COCOK_FORMAT`, **bukan** bukti bahwa target
benar-benar ada, adalah langganan yang tepat, punya tarif benar atau layak
diisolir. `router_targets` dalam file adalah data masukan yang disediakan
manusia, bukan hasil pembacaan MikroTik oleh command.

Ringkasan dari audit ini dapat dijadikan bagian `target_reconciliation`
pada file `billing:readiness`, bersama metadata snapshot koleksi/periode/
timestamp yang sesuai. Hitungan kandidat keseluruhan harus sama dengan
`billing.candidates`. Laporan kesiapan tetap `BLOCKED` dan exit code 1
meskipun seluruh daftar sintetis cocok. Tidak ada akses `--apply`.

## 8. Validasi silang hitungan rekonsiliasi

`billing:readiness` tidak lagi mempercayai label `valid: true` saja.
Setiap kategori pada `target_reconciliation` **wajib** menyertakan bilangan
bulat tidak negatif untuk `billing`, `router`, `missing`, `extra`,
`duplicate_billing`, `duplicate_router`, dan `invalid`. Untuk dianggap
konsisten, `billing` harus sama dengan `router` dan seluruh hitungan masalah
harus nol. Jumlah kategori harus sama dengan `overall.billing_total` dan
`billing.candidates`. Kode `error` non-null juga membuatnya perlu review.

Pengaman ini mendeteksi ringkasan yang tidak konsisten, **bukan**
mengotentikasi sumber data. File yang diisi manual masih bisa memuat
angka keliru. Tidak ada eksekusi jaringan maupun izin membuka `--apply`.

```powershell
php vendor/phpunit/phpunit/phpunit tests/Unit/BillingReadinessReportTest.php
php artisan billing:readiness tests/fixtures/billing-readiness-synthetic.json
```

## 9. Bukti keberhasilan operasi router pada batch cron

Jalur eksekusi cron tanggal 6 dan 16 (yang **masih dikunci**) kini meminta
`Mikromon::setMikrotik(..., true)` mengembalikan **boolean `true`** untuk
perubahan router yang telah diakui, dibaca ulang, dan dicatat ke database.
`RouterBatchRunner` menolak semua string, termasuk teks `success` atau
`error`, serta angka, null, dan array. Pada respons gagal/ambigu, status
batch dicatat sebagai `NO_CONFIRMED_CHANGE`; exception router dicatat
`ROUTER_EXCEPTION` tanpa isi exception atau kredensial.

Parameter opsional `$returnVerified = false` mempertahankan format teks
lama untuk pemanggil `setMikrotik` yang bukan cron. Jalur cron memakai
modus boolean dengan satu target langganan per panggilan. Hasilnya masih
belum diuji pada perangkat nyata dan **tidak boleh** digunakan untuk
membuka `--apply`.

```powershell
php vendor/phpunit/phpunit/phpunit tests/Unit/RouterBatchRunnerTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/BillingCronSelectionTest.php
```

## 10. Pengaman batch dan penyimpanan status langganan

Sebelum memanggil operasi RouterOS, `RouterBatchRunner` memeriksa
seluruh ID langganan. ID ganda tidak diproses (kedua kemunculannya
ditolak sebagai `DUPLICATE_SUBSCRIPTION_ID`). ID tidak valid atau tidak
ada dilaporkan `INVALID_SUBSCRIPTION_ID`. Target lainnya tetap
diproses terpisah jika callback memungkinkan.

`Mikromon::applyStatusAfterRouter` juga menolak status selain 0/1,
ID tidak valid, dan langganan yang tidak ada **sebelum menulis router**.
Jalur status cron wajib memberikan callback baca-ulang RouterOS.
Setelah write diakui dan baca-ulang cocok, pembaruan status database
diikuti oleh pembacaan ulang status baris tersebut. Jika baris tidak
ditemukan atau nilai akhir salah, operasi tidak dapat dilaporkan
sebagai berhasil. DB update yang tidak mengubah nilai karena status
sudah sama tetap dapat sukses bila nilai tersimpan cocok.

Peringatan: operasi jaringan dan DB tidak transaksional; keberhasilan
router lalu kegagalan database masih mungkin membuat keadaan keduanya
berbeda. Pengaman ini **mendeteksi**, tidak otomatis melakukan rollback
perangkat. `--apply` tetap terkunci.

```powershell
php vendor/phpunit/phpunit/phpunit tests/Unit/RouterBatchRunnerTest.php
php vendor/phpunit/phpunit/phpunit tests/Unit/RouterStatusCommitterTest.php
php vendor/phpunit/phpunit/phpunit tests/Feature/BillingCronSelectionTest.php
```
