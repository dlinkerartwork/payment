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
