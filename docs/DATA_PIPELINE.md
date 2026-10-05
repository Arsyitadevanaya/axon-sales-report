# DATA_PIPELINE — Import & Pembersihan Dataset classicmodels

| Field | Nilai |
|-------|-------|
| Versi | 1.1 |
| Status | Implementasi selesai & terverifikasi |
| Referensi | `docs/PRD.md` §11, `docs/ARCHITECTURE.md` §5, `docs/SECURITY.md` (SEC-25), `docs/RISK.md` RSK-03 |
| Setup/troubleshoot | `docs/SETUP.md` |
| **Acuan angka** | **Dataset `classicmodels` setelah pembersihan — bukan dokumen mana pun** (lihat §8.2) |

Dokumen ini menjelaskan bagaimana dataset `classicmodels` masuk ke MySQL, bagaimana
anomali data dibersihkan, dan **mengapa** tiap keputusan diambil. Untuk langkah
pemasangan, lihat `docs/SETUP.md`.

> **Arah acuan.** Pipeline data ini adalah sumber kebenaran angka, bukan dokumen
> yang perlu diikuti. `Axon SQL (1).sql` adalah bahan soal, bukan spesifikasi —
> lihat §8.2 dan §8.3.

---

## 1. Ringkasan

```
source/axon_sales_mysql.sql          Dump: 8 CREATE TABLE + 8 INSERT, charset latin1
        │
        │  cmd /c "mysql -u root --default-character-set=utf8mb4 < ..."
        ▼
MySQL · classicmodels                3.864 baris, masih data mentah
        │
        │  ① 2026_09_28_000001_trim_classicmodels_text_columns
        │       TRIM() semua kolom char/varchar/text
        ▼
   spasi tepi hilang
        │
        │  ② 2026_09_28_000002_convert_classicmodels_to_utf8mb4
        │       ALTER TABLE ... CONVERT TO CHARACTER SET utf8mb4
        ▼
   charset seragam, FK tetap valid
        │
        │  ③ 2026_09_28_000003_add_role_to_users_table
        │       kolom role di tabel users
        ▼
   ④ RoleSeeder                 →  admin / analyst / viewer
   ⑤ data:quality               →  verifikasi, exit code untuk CI
```

Semua langkah ①–③ dijalankan oleh `php artisan migrate`, sehingga **pembersihan
tidak pernah menjadi langkah manual**.

---

## 2. Berkas yang Terlibat

| Berkas | Peran |
|--------|-------|
| `source/axon_sales_mysql.sql` | Sumber data. **Read-only** — tidak boleh diedit (ARCHITECTURE §5). Hardcode `USE classicmodels` dan `DROP TABLE`, lihat §5.2 |
| `app/Services/DataCleaner.php` | Semua logika pembersihan. Dipakai bersama oleh migration, command, dan pengujian |
| `database/migrations/2026_09_28_000001_trim_classicmodels_text_columns.php` | Tahap ① |
| `database/migrations/2026_09_28_000002_convert_classicmodels_to_utf8mb4.php` | Tahap ② |
| `database/migrations/2026_09_28_000003_add_role_to_users_table.php` | Tahap ③ |
| `app/Enums/Role.php` | Enum `admin` / `analyst` / `viewer` |
| `database/seeders/RoleSeeder.php` | Tahap ④ |
| `app/Console/Commands/DataQualityCheck.php` | Tahap ⑤ (`data:quality`) |
| `Makefile` | Otomatisasi seluruh rantai di atas (`make setup`) |

---

## 3. Temuan Anomali pada Data

Ditemukan dengan audit `BINARY` terhadap seluruh 38 kolom teks di 8 tabel
(metodologi yang sama dengan `DataCleaner::textColumns()`, agar angka di sini
dapat direproduksi). Rincian tipe datanya: 35 `varchar`, 2 `mediumtext`,
1 `longtext` — tidak ada kolom `char` maupun `text` biasa.

### 3.1 Yang diperbaiki otomatis

| Tabel | Kolom | Baris | Contoh | Perbaikan |
|-------|-------|-------|--------|-----------|
| `customers` | `contactFirstName` | 44 | `'Carine '` | TRIM |
| `customers` | `city` | 2 | `'Auckland  '` | TRIM |
| `customers` | `country` | 2 | `'Norway  '` | TRIM |
| `customers` | `addressLine1` | 1 | `'Rte des Arsenaux 41 '` | TRIM |
| `customers` | `phone` | 1 | `' +49 89 61 08 9555'` | TRIM |
| `customers` | `postalCode` | 1 | `' 530-0003'` | TRIM |
| `orders` | `comments` | 1 | `' I need all the information…'` | TRIM |

Total **52 baris di 7 kolom**. Setelah perbaikan: `hex(country)` untuk Norway
berubah dari `4E6F727761792020` menjadi `4E6F72776179`.

### 3.2 Encoding

| Aspek | Nilai |
|-------|-------|
| Encoding file | UTF-8 (68 byte non-ASCII: `é`, `–`, `©`, `¼`, `¤`) |
| Deklarasi dump | `SET NAMES utf8` |
| Encoding tabel | `DEFAULT CHARSET=latin1` — ditulis **di dalam `CREATE TABLE`** |

Karena `CHARSET=latin1` melekat pada setiap `CREATE TABLE`, tabel akan tetap latin1
meskipun database-nya dibuat `utf8mb4`. Data byte-nya sendiri tidak rusak —
`Luleå` tersimpan sebagai `4C 75 6C 65 E5` (satu byte, hasil konversi utf8→latin1
yang benar). Yang rusak adalah **penampilannya** di aplikasi.

### 3.3 Yang sengaja tidak disentuh

| Temuan | Jumlah | Keputusan |
|--------|--------|-----------|
| Spasi ganda **di tengah** nilai | 10 baris / 3 kolom | ⚠️ Dilaporkan, **tidak** diperbaiki — lihat §6.1 |
| Nilai `NULL` (`state`, `shippedDate`, `reportsTo`, `addressLine2`, `salesRepEmployeeNumber`, `creditLimit`, `textDescription`, `image`) | — | ✅ Sengaja. Semuanya `DEFAULT NULL` di skema |
| String kosong `''` | 0 | Tidak ada masalah |
| Spasi di awal nilai | 0 | Tidak ada masalah |

Nilai `NULL` di sini **bukan** data rusak. `state` NULL berarti negara tersebut
tidak memiliki provinsi (`Singapore`, `UK`); `shippedDate` NULL berarti order
belum dikirim. Menghapus atau mengisi nilai-nilai itu akan merusak data.

---

## 4. Keputusan Desain

### 4.1 Tabel dibuat oleh import dump, bukan oleh migration

`docs/ARCHITECTURE.md` §5 menyatakan *"migration membuat tabel dari nol"*.
Implementasi ini **menyimpangi** hal tersebut: dump yang membuat tabel.

**Alasan.** Dua bagian file tersebut tidak dapat dipisahkan tanpa mengedit dump:

- `CREATE TABLE` dan `INSERT` berada dalam satu file, bercampur
- Menghapus `CREATE TABLE` dari dump berarti mengedit file yang terlarang

Pendekatan alternatif (dump ke `classicmodels_raw`, seeder menarik dari sana)
menambah satu database dan satu koneksi tanpa memberi manfaat nyata, karena
normalisasi tetap harus ditulis manual.

**Konsekuensi yang diterima:** skema database ditentukan oleh dump, bukan oleh
kode. Jika dump diperbarui, migration tidak ikut adapts — wajib ditulis ulang.

### 4.2 Deteksi spasi wajib `BINARY`

Ini jebakan paling halus di proyek ini. Charset bawaan dump adalah
`latin1_swedish_ci`, yang bertipe **`PAD SPACE`** — spasi di akhir dianggap tidak
signifikan saat perbandingan. Akibatnya:

```sql
-- SELALU mengembalikan 0 baris, apa pun isi datanya
SELECT * FROM customers WHERE country <> TRIM(country);

-- BENAR: perbandingan byte per byte
SELECT * FROM customers WHERE BINARY country <> BINARY TRIM(country);
```

Deteksi biasa akan melaporkan data sudah bersih padahal belum. `DataCleaner`
serta `data:quality` memakai bentuk `BINARY` di seluruh pemindaian.

Konsekuensi lanjutan: bila tabel dibiarkan apa adanya lalu dikonversi ke
`utf8mb4_0900_ai_ci` (tipe `NO PAD`), anomali yang tadinya tersembunyi akan
**muncul** sebagai dua negara terpisah di chart. Karena itu TRIM harus berjalan
sebelum konversi charset.

### 4.3 Urutan migration: TRIM dulu, baru konversi charset

Migration bernomor `000001` (TRIM) dan `000002` (konversi). Urutan ini disengaja:

- Jika konversi lebih dulu, `Norway  ` dan `Norway` menjadi berbeda di bawah
  collation `NO PAD` — di antara kedua migration ada jendela di mana data terlihat
  salah di chart.
- Jika TRIM lebih dulu, tidak ada jendela tersebut sama sekali.

### 4.4 Konversi charset memakai `FOREIGN_KEY_CHECKS = 0`

Mengubah charset tabel satu per satu membuat foreign key ke tabel yang belum
dikonversi menjadi tidak kompatibel. MySQL menolak dengan:

```
ERROR 3780: Referencing column 'officeCode' and referenced column 'officeCode'
in foreign key constraint 'employees_ibfk_2' are incompatible
```

Relasi yang memicu (sesuai urutan pembuatan di dump):

```
1. customers   → employees      ❌ employees belum ada
2. employees   → offices        ❌ offices belum ada
4. orderdetails→ orders         ❌ orders belum ada
4. orderdetails→ products       ❌ products belum ada
```

`DataCleaner::convertToUtf8mb4()` membungkus loop dalam
`SET FOREIGN_KEY_CHECKS = 0` … `SET FOREIGN_KEY_CHECKS = 1` di dalam blok
`try/finally`, sehingga pemeriksaan FK selalu dipulihkan walau terjadi error.

Alternatifnya adalah mengurutkan tabel secara topologis, tetapi urutan seperti
itu rapuh: ia harus diperbarui setiap kali skema dump berubah.

### 4.5 TRIM generik, bukan daftar kolom manual

`DataCleaner::textColumns()` membaca daftar kolom bertipe `char`/`varchar`/`text`
langsung dari `information_schema`, lalu memproses semuanya. Rencana awal hanya
`TRIM(country, city)` — yang akan meninggalkan 48 baris kotor karena
tidak mencakup `contactFirstName`.

Efek sampingnya: bila dump diperbarui dengan kolom baru, kolom itu ikut
dibersihkan tanpa perlu mengubah kode.

### 4.6 Pembersihan diletakkan di service, bukan di migration

`migration` maupun `command` sama-sama memanggil `App\Services\DataCleaner`.
Alasannya adalah masalah "ayam-dtelur":

```
Developer meng-import ulang dump ke database yang sudah dibersihkan
  → data kembali mentah
  → tetapi Laravel menganggap migration sudah pernah jalan
  → php artisan migrate tidak melakukan apa pun
```

Dengan service yang dapat dipanggil ulang kapan pun, masalah ini selesai.
`php artisan data:quality --fix` menjalankan pembersihan yang sama secara
idempoten, dan aman dipanggil berkali-kali.

### 4.7 Target charset mengikuti konfigurasi Laravel

`DataCleaner::CHARSET` = `utf8mb4`, `COLLATION` = `utf8mb4_unicode_ci` — sama
dengan `config/database.php` dan nilai bawaan `.env`. Dipilih
`utf8mb4_unicode_ci` (tipe `PAD SPACE`) alih-alih `utf8mb4_0900_ai_ci` (tipe
`NO PAD`) demi menjaga perilaku perbandingan tetap sama dengan sebelum konversi.

---

## 5. Operasi

### 5.1 Onboarding developer baru

Dua langkah ini **manual** dan disengaja: Makefile tidak pernah membuat
database dan tidak pernah menulis `.env`.

```sql
CREATE DATABASE classicmodels CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Lalu isi `DB_CONNECTION`, `DB_DATABASE=classicmodels`, dan kredensial MySQL di
`.env`. Setelah itu seluruh rantai berjalan otomatis:

```bash
make setup
```

### 5.2 Memuat ulang 8 tabel dataset dari nol

```bash
make import
```

> ### ⚠️ Jangan import dump secara manual tanpa drop tabel dulu
>
> Dua baris di dalam dump membuatnya **destruktif**:
>
> ```sql
> DROP TABLE IF EXISTS `customers`;   -- baris 32, dan 7 baris lain
> USE `classicmodels`;                -- baris 28
> ```
>
> Konsekuensinya:
>
> 1. **Nama database terkunci.** `USE classicmodels` mengabaikan nama database
>    yang diberikan di baris perintah. `mysql scratch_audit < dump` tetap menulis
>    ke `classicmodels`. Database tidak bisa dinamai lain tanpa mengedit dump —
>    yang dilarang oleh `ARCHITECTURE.md` §5.
> 2. **Tabel lama dihapus diam-diam.** Import ke database yang sudah terisi akan
>    menjalankan `DROP TABLE` lebih dulu. Tidak ada peringatan, tidak ada backup.
> 3. **Import gagal menyisakan setengah jadi.** Karena `DROP TABLE` sudah berjalan
>    sebelum error FK, tabel bisa hilang permanen. Hal ini benar-benar terjadi
>    saat penulisan dokumen ini diuji: `employees` (23 baris) hilang dan
>    `customers` kembali ke latin1 mentah. Pemulihan hanya mungkin lewat
>    `make import`.
>
> Karena itu `make import` **tidak pernah** menjalankan `mysql < dump` apa adanya.
> Target itu selalu drop 8 tabel dataset lebih dulu, dengan urutan anak dulu
> (`orderdetails` → `payments` → `employees` → `customers` → `offices` →
> `orders` → `productlines` → `products`), baru mengimpor.
>
> Droppable inilah yang menutup celah `ERROR 3780`: tanpa itu, `offices` yang
> sudah ada dengan charset `utf8mb4` ditolak FK `latin1` dari `employees` yang
> baru dibuat oleh dump.
>
> Yang **tidak pernah** dilakukan `make import`: menghapus database, dan
> menyentuh tabel aplikasi (`users`, `cache`, `sessions`, dll). Karena itu
> `make import` aman dijalankan berulang kali di database yang sudah berisi
> data aplikasi.
>
> Tetap jangan menggabungkan dump dengan `php artisan migrate:fresh` pada
> database yang sama — `migrate:fresh` menghapus **semua** tabel **setelah**
> dump selesai, membuang hasil import.

### 5.3 Verifikasi
```powershell
php artisan data:quality
php artisan data:quality --json     # untuk CI
```

Keluarannya mencakup jumlah baris per tabel, status encoding, status spasi
berlebih, dan daftar spasi ganda internal sebagai peringatan. Exit code `0`
bila bersih, `1` bila ada encoding/spasi tepi yang belum dibereskan.

### 5.4 Memperbaiki setelah data kembali kotor
```powershell
php artisan data:quality --fix
```

### 5.5 Setelah dump diperbarui
1. `make import`
2. `php artisan data:quality` — harus keluar bersih sebelum melangkah
3. Catat ulang angka acuan dari database yang **sudah** dibersihkan (§8.2, §8.4)
4. Jalankan ulang query baseline, bandingkan dengan angka acuan baru

> Angka acuan tidak pernah ditulis manual. Selalu turunkan dari output database
> setelah langkah 2. Dataset ini berisi **27** negara, dan jumlah itu tetap 27
> sebelum maupun sesudah pembersihan (§8.4).

---

## 6. Batasan yang Diketahui

### 6.1 Spasi ganda di tengah nilai tidak diperbaiki

`TRIM()` hanya menghapus spasi di awal dan akhir. Tiga kolom masih memiliki spasi
ganda di tengah — 10 baris total:

| Tabel | Kolom | Baris | Contoh |
|-------|-------|-------|--------|
| `products` | `productDescription` | 6 | `'Features opening trunk,  working steering system'` |
| `orders` | `comments` | 3 | `'…well stocked.  I need all…'` |
| `customers` | `addressLine1` | 1 | `'Berguvsvägen  8'` |

Nilai-nilai ini **disengaja dibiarkan** dan dilaporkan sebagai peringatan.
Mengganti spasi ganda internal dengan spasi tunggal secara menyeluruh berisiko
mengubah data yang memang bermakna. Pembersihan ini diputuskan manual per kasus.

### 6.2 Tidak ada tabel `vendors`

Dump tidak memuat tabel `vendors`; hanya ada kolom `products.productVendor`.
Modul Vendor karena itu hanya bisa menampilkan: jumlah produk per vendor,
total kuantitas, dan revenue per vendor. **Tidak tersedia** data kontak vendor.

Lihat `docs/PRD.md` §4 — modul Vendor tercantum di scope, dengan batasan bahwa
analisisnya hanya bisa bersandar pada `products.productVendor`.

### 6.3 Skema bukan hasil kod

Karena tabel dibuat oleh dump, tidak ada catatan di repo yang menjelaskan struktur
kolom selain file SQL itu sendiri. Jika tim butuh sumber kebenaran skema,
ekspor definisi tabel ke `docs/SCHEMA.md`.

### 6.4 Password seed

`RoleSeeder` memakai `SEED_USER_PASSWORD` dari `.env`, default `password`.
Akun hasil seed (`admin@axon.test`, `analyst@axon.test`, `viewer@axon.test`)
adalah **akun pengembangan** dan tidak boleh ada di staging maupun produksi.

---

## 7. Kontrol Keamanan

| ID | Penerapan |
|----|-----------|
| SEC-25 | Tidak ada kredensial di dalam kode. Password seed dibaca dari `.env`; `.env` tidak di-commit |
| RSK-06 | `source/axon_sales_mysql.sql` berisi data contoh, bukan PII nyata. Tetap tidak di-commit sampai dipastikan |
| SEC-13 | `data:quality` cocok dipakai sebagai gerbang CI (exit code non-nol) |
| TM-15 | Pembersihan deterministik dan idempoten — tidak ada keadaan yang bisa "rusak" |
| TM-16 | Kredensial DB hanya di `.env`, tidak pernah ditulis di migration atau service |

---

## 8. Tindak Lanjut

### 8.1 Belum ada pembatas akses (scope saat ini: user biasa)

Kolom `role` dan enum-nya sudah ada (tahap ③ + RoleSeeder), tetapi **belum ada
middleware RBAC** — ketiga role hanya berbeda di level database, tidak ada
pembatas akses di aplikasi. Untuk saat ini aplikasi berjalan pada scope user
tunggal tanpa pembeda hak akses (lihat `docs/SECURITY.md`).

Jika nanti RBAC dibutuhkan, yang perlu dibuat:
- `config/roles.php` (matrix akses per route)
- Middleware `role:` yang dipasang di seluruh route
- Default-deny: route baru otomatis butuh autentikasi
- Tabel `audit_logs`

### 8.2 Arah acuan: dataset yang sudah dibersihkan

`Axon SQL (1).sql` **bukan** sumber kebenaran. Arahnya terbalik dari yang
biasanya diasumsikan:

```
                    dataset classicmodels setelah pembersihan
                    (3.864 baris, utf8mb4, terverifikasi)
                                 │
              ┌──────────────────┼──────────────────┐
              ▼                  ▼                  ▼
        angka baseline      hasil dashboard    koreksi PR/SQL
        yang diuji      →   yang ditampilkan  →  yang salah
```

Dengan kata lain: **pipeline data adalah acuan, bukan dokumen acuan yang
diikuti.** Urutan kerja yang benar:

1. Bersihkan dataset (pipeline ini).
2. Catat angka dari database hasil pembersihan.
3. Jalankan query, bandingkan dengan angka acuan.
4. Bila meleset, yang salah **query-nya** — bukan angkanya.

Yang tidak boleh terjadi: menyesuaikan angka agar cocok dengan query yang keliru.

### 8.3 Kenapa `Axon SQL (1).sql` tidak bisa jadi acuan

File itu berisi 28 query + 2 stored procedure, tetapi polanya adalah file
latihan bertanda "Write a query to find…", bukan spesifikasi. Sebagian isinya
salah, dan sebagian lagi tidak bisa dijalankan sama sekali:

| Lokasi | Masalah | Dampak |
|--------|---------|--------|
| Baris 288 | `concat(contactFirstName,contactLastName)` tanpa spasi | `"AnnaJenkins"` — nama customer salah, tidak terdeteksi |
| Baris 289–292 | `CASE` tanpa `ELSE` | `creditLimit` tepat 10000/75000 menghasilkan `NULL` — baris hilang dari chart |
| Baris 298, 322 | `delimiter` adalah perintah mysql client | Gagal total via PDO → tidak bisa dipakai untuk query terotomasi |
| Baris 172 | `HAVING` tanpa `GROUP BY` | Secara semantik seharusnya `WHERE`; menyaring baris per grup |

Jadi file itu **tetap berguna sebagai bahan soal** — daftar kasus yang perlu
dikerjakan developer — tetapi **tidak boleh dipakai untuk menentukan angka
yang dianggap benar**.

Dua modul PRD **tidak punya baseline sama sekali**: Order Fulfillment dan
Inventory/Unsold (hanya ada `sum(quantityInStock)` per product line). Untuk
keduanya, angka harus diturunkan dari dataset bersih, bukan dari dokumen.

### 8.4 Angka acuan hanya sah dari database yang sudah dibersihkan

Angka acuan tetap harus dicatat setelah `php artisan data:quality` keluar bersih
(`Encoding bersih` + `Spasi berlebih di tepi bersih`).

Tapi perlu diluruskan alasannya, karena dulu dokumen ini memberi contoh yang
**salah**: `GROUP BY country` disebut menghasilkan 24 negara sebelum TRIM dan 23
sesudahnya. Angka itu tidak pernah benar.

Yang sebenarnya, terukur langsung ke dump mentah dan ke database bersih:

| Keadaan | `COUNT(DISTINCT country)` |
|---------|--------------------------|
| Dump mentah, `latin1_swedish_ci` | **27** |
| Setelah `make import` + `data:quality --fix` | **27** |

TRIM **tidak mengubah** jumlah negara. Alasannya ada di §4.2: `latin1_swedish_ci`
dan `utf8mb4_unicode_ci` sama-sama bertipe `PAD SPACE`, jadi `'Norway  '` dan
`'Norway'` tetap terhitung satu grup untuk `GROUP BY` maupun `COUNT(DISTINCT)`.

Yang sebenarnya dilindungi TRIM adalah risiko **ke depan**: bila suatu saat
collation diganti ke tipe `NO PAD`, kedua nilai itu akan terpecah menjadi dua
negara di chart. Setelah dibersihkan, keduanya sudah identik — terverifikasi
 bahwa `utf8mb4_unicode_ci` dan `utf8mb4_0900_as_cs` sama-sama menghasilkan 27.

Angka "24" dan "23" kemungkinan besar hasil salah baca nomor soal `-- 23.` dan
`-- 24.` pada `Axon SQL (1).sql`. File itu tidak memuat query penghitung
negara sama sekali.
